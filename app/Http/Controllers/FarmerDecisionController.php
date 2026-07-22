<?php

namespace App\Http\Controllers;

use App\Models\FarmerDecision;
use App\Models\RiceVariety;
use App\Services\FarmerDecisionService;
use App\Services\MarketIntelligenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FarmerDecisionController extends Controller
{
    public function __invoke(
        Request $request,
        FarmerDecisionService $decisions,
        MarketIntelligenceService $intelligence,
    ): View {
        $varieties = RiceVariety::query()
            ->active()
            ->where('category', RiceVariety::CATEGORY_PALAY)
            ->orderBy('name')
            ->get();

        $validated = validator($request->query(), [
            'rice_variety_id' => ['nullable', 'integer', Rule::in($varieties->pluck('id')->all())],
            'weight_kg' => ['nullable', 'numeric', 'min:1', 'max:100000'],
            'transport' => ['nullable', 'array'],
            'transport.*' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'deductions' => ['nullable', 'array'],
            'deductions.*' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'calculate' => ['nullable', 'boolean'],
        ])->validate();

        $selectedVariety = $varieties->firstWhere('id', (int) ($validated['rice_variety_id'] ?? 0))
            ?? $varieties->first();
        $weightKg = round((float) ($validated['weight_kg'] ?? 1000), 2);
        $offers = $selectedVariety
            ? $decisions->buyerOffers(
                $selectedVariety,
                $weightKg,
                $validated['transport'] ?? [],
                $validated['deductions'] ?? [],
            )
            : collect();
        $freshOffers = $offers->where('is_stale', false)->values();
        $calculated = (bool) ($validated['calculate'] ?? false);
        $bestOffer = $calculated && $freshOffers->count() >= 2
            ? $freshOffers->sortByDesc('net_income')->first()
            : null;
        $firstOffer = $offers->first();
        $dataScope = (bool) ($firstOffer['is_demo'] ?? false) ? 'demo' : 'real';
        $marketSummary = $selectedVariety && $offers->isNotEmpty()
            ? $intelligence->summaryFor($selectedVariety, $dataScope, true)
            : null;
        $marketAdvice = $intelligence->adviceFor($marketSummary);
        $marketContextVersion = $this->marketContextVersion($marketSummary, $marketAdvice);
        $calculationVersions = $offers->mapWithKeys(fn (array $offer) => [
            $offer['source_id'] => $this->calculationVersion($offer, $weightKg, $marketContextVersion),
        ]);

        return view('pages.sell-calculator', [
            'title' => __('farmer.calculator.title'),
            'location' => "M'lang, North Cotabato",
            'varieties' => $varieties,
            'selectedVariety' => $selectedVariety,
            'weightKg' => $weightKg,
            'offers' => $offers,
            'freshOfferCount' => $freshOffers->count(),
            'calculated' => $calculated,
            'bestOffer' => $bestOffer,
            'marketAdvice' => $marketAdvice,
            'marketAdviceReason' => $this->localizedAdviceReason($marketAdvice, $marketSummary),
            'calculationVersions' => $calculationVersions,
            'hasDemoData' => $offers->contains('is_demo', true),
        ]);
    }

    public function store(
        Request $request,
        FarmerDecisionService $decisions,
        MarketIntelligenceService $intelligence,
    ): RedirectResponse {
        $validated = $request->validate([
            'rice_variety_id' => [
                'required',
                'integer',
                Rule::exists('rice_varieties', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->where('category', RiceVariety::CATEGORY_PALAY)),
            ],
            'market_source_id' => [
                'required',
                'integer',
                Rule::exists('market_sources', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->whereIn('source_type', ['rice_mill', 'buy_and_sell'])),
            ],
            'price_record_id' => ['required', 'integer', 'min:1'],
            'calculation_version' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'weight_kg' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:100000'],
            'transport_cost' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'other_deductions' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'research_consent' => ['nullable', 'boolean'],
        ]);

        $variety = RiceVariety::findOrFail($validated['rice_variety_id']);
        $sourceId = (int) $validated['market_source_id'];
        $weightKg = round((float) $validated['weight_kg'], 2);
        $transport = round((float) ($validated['transport_cost'] ?? 0), 2);
        $deductions = round((float) ($validated['other_deductions'] ?? 0), 2);
        $offers = $decisions->buyerOffers(
            $variety,
            $weightKg,
            [$sourceId => $transport],
            [$sourceId => $deductions],
        );
        $offer = $offers->firstWhere('source_id', $sourceId);

        if ($offer === null) {
            throw ValidationException::withMessages([
                'market_source_id' => __('farmer.calculator.buyer_unavailable'),
            ]);
        }

        $dataScope = $offer['is_demo'] ? 'demo' : 'real';
        $summary = $intelligence->summaryFor($variety, $dataScope, true);
        $advice = $intelligence->adviceFor($summary);
        $marketContextVersion = $this->marketContextVersion($summary, $advice);
        $calculationVersion = $this->calculationVersion($offer, $weightKg, $marketContextVersion);

        if ((int) $validated['price_record_id'] !== (int) $offer['price_record_id']
            || ! hash_equals($validated['calculation_version'], $calculationVersion)) {
            throw ValidationException::withMessages([
                'calculation_version' => __('farmer.calculator.recalculate'),
            ]);
        }

        $researchConsent = ! $offer['is_demo'] && $request->boolean('research_consent');

        FarmerDecision::create([
            'user_id' => $request->user()->id,
            'rice_variety_id' => $variety->id,
            'market_source_id' => $sourceId,
            'decided_at' => now(),
            'weight_kg' => $weightKg,
            'price_per_kg' => $offer['price_per_kg'],
            'transport_cost' => $offer['transport_cost'],
            'other_deductions' => $offer['deductions'],
            'estimated_net_income' => $offer['net_income'],
            'advice_action' => $advice['action'],
            'advice_code' => $advice['action_code'],
            'advice_confidence' => $advice['confidence'],
            'algorithm_version' => FarmerDecisionService::ALGORITHM_VERSION.'+'.MarketIntelligenceService::ALGORITHM_VERSION,
            'calculation_version' => $calculationVersion,
            'data_scope' => $dataScope,
            'evidence_date' => $offer['recorded_on'],
            'evidence_snapshot' => [
                'chosen_offer' => $this->offerSnapshot($offer, $weightKg),
                'market_summary' => $this->summarySnapshot($summary),
                'advice' => [
                    'action_code' => $advice['action_code'],
                    'action' => $advice['action'],
                    'confidence' => $advice['confidence'],
                    'reason' => $advice['reason'],
                    'methodology' => $advice['methodology'],
                    'data_scope' => $advice['data_scope'],
                ],
            ],
            'research_consent' => $researchConsent,
            'research_consent_version' => $researchConsent ? FarmerDecision::RESEARCH_CONSENT_VERSION : null,
            'research_consented_at' => $researchConsent ? now() : null,
        ]);

        return redirect()
            ->route('farmer.outcomes.index')
            ->with('status', __('farmer.decisions.saved'));
    }

    public function withdrawResearchConsent(Request $request, FarmerDecision $farmerDecision): RedirectResponse
    {
        $decision = $request->user()->farmerDecisions()
            ->where('research_consent', true)
            ->findOrFail($farmerDecision->id);

        $decision->update([
            'research_consent' => false,
            'research_consent_withdrawn_at' => now(),
        ]);

        return redirect()
            ->route('farmer.outcomes.index')
            ->with('status', __('farmer.research.withdrawn'));
    }

    /**
     * @param  array<string, mixed>  $offer
     * @return array<string, mixed>
     */
    private function offerSnapshot(array $offer, float $weightKg): array
    {
        return [
            'price_record_id' => $offer['price_record_id'],
            'source_id' => $offer['source_id'],
            'source_name' => $offer['source_name'],
            'barangay' => $offer['barangay'],
            'price_per_kg' => $offer['price_per_kg'],
            'recorded_on' => $offer['recorded_on']->toDateString(),
            'freshness_days' => $offer['freshness_days'],
            'is_stale' => $offer['is_stale'],
            'is_demo' => $offer['is_demo'],
            'collection_method' => $offer['collection_method'],
            'verification_status' => $offer['verification_status'],
            'verified_by_user_id' => $offer['verified_by_user_id'],
            'verified_at' => $offer['verified_at']?->toIso8601String(),
            'reference_number' => $offer['reference_number'],
            'price_record_updated_at' => $offer['price_record_updated_at']->toIso8601String(),
            'weight_kg' => $weightKg,
            'transport_cost' => $offer['transport_cost'],
            'other_deductions' => $offer['deductions'],
            'gross_income' => $offer['gross_income'],
            'estimated_net_income' => $offer['net_income'],
            'net_per_kg' => $offer['net_per_kg'],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $summary
     * @return array<string, mixed>|null
     */
    private function summarySnapshot(?array $summary): ?array
    {
        if ($summary === null) {
            return null;
        }

        return [
            'variety_id' => $summary['variety_id'],
            'variety_slug' => $summary['variety_slug'],
            'category' => $summary['category'],
            'category_label' => $summary['category_label'],
            'name' => $summary['name'],
            'price' => $summary['price'],
            'change_percent' => $summary['change_percent'],
            'confidence' => $summary['confidence'],
            'coverage' => $summary['coverage'],
            'trend_evidence' => $summary['trend_evidence'],
            'trend' => $summary['trend'],
            'source_count' => $summary['source_count'],
            'comparison_day_count' => $summary['comparison_day_count'],
            'comparison_source_count' => $summary['comparison_source_count'],
            'matched_source_count' => $summary['matched_source_count'],
            'comparison_start' => $summary['comparison_start']?->toDateString(),
            'comparison_end' => $summary['comparison_end']?->toDateString(),
            'record_count_30d' => $summary['record_count_30d'],
            'average_30d' => $summary['average_30d'],
            'minimum_30d' => $summary['minimum_30d'],
            'maximum_30d' => $summary['maximum_30d'],
            'recorded_on' => $summary['recorded_on']->toDateString(),
            'freshness_days' => $summary['freshness_days'],
            'data_scope' => $summary['data_scope'],
            'daily_averages' => $summary['daily_averages'],
            'evidence_records' => $summary['evidence_records'],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $summary
     * @param  array<string, mixed>  $advice
     */
    private function marketContextVersion(?array $summary, array $advice): string
    {
        $summarySnapshot = $this->summarySnapshot($summary);

        if ($summarySnapshot !== null) {
            $summarySnapshot['evidence_records'] = collect($summarySnapshot['evidence_records'])
                ->sortBy('price_record_id')
                ->values()
                ->all();
        }

        return hash('sha256', json_encode([
            'market_algorithm' => MarketIntelligenceService::ALGORITHM_VERSION,
            'market_summary' => $summarySnapshot,
            'advice' => [
                'action_code' => $advice['action_code'],
                'action' => $advice['action'],
                'confidence' => $advice['confidence'],
                'reason' => $advice['reason'],
                'methodology' => $advice['methodology'],
                'data_scope' => $advice['data_scope'],
            ],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<string, mixed>  $offer
     */
    private function calculationVersion(array $offer, float $weightKg, string $marketContextVersion): string
    {
        $canonicalCalculation = json_encode([
            'buyer_algorithm' => FarmerDecisionService::ALGORITHM_VERSION,
            'chosen_offer' => $this->offerSnapshot($offer, $weightKg),
            'market_context_version' => $marketContextVersion,
        ], JSON_THROW_ON_ERROR);

        return hash_hmac('sha256', $canonicalCalculation, (string) config('app.key'));
    }

    /**
     * @param  array<string, mixed>  $advice
     * @param  array<string, mixed>|null  $summary
     */
    private function localizedAdviceReason(array $advice, ?array $summary): string
    {
        return __('farmer.advice_reasons.'.$advice['action_code'], [
            'name' => $summary['name'] ?? __('farmer.calculator.market_evidence'),
            'days' => $summary['freshness_days'] ?? 0,
            'limit' => MarketIntelligenceService::STALE_AFTER_DAYS,
            'sources' => $summary['source_count'] ?? 0,
            'matched' => $summary['matched_source_count'] ?? 0,
            'change' => number_format(abs((float) ($summary['change_percent'] ?? 0)), 1),
            'comparison_days' => $summary['comparison_day_count'] ?? 0,
            'start' => data_get($summary, 'comparison_start')?->translatedFormat('M j') ?? '—',
            'end' => data_get($summary, 'comparison_end')?->translatedFormat('M j') ?? '—',
        ]);
    }
}
