<?php

namespace App\Http\Controllers;

use App\Models\FarmerSaleOutcome;
use App\Models\MarketSource;
use App\Models\RiceVariety;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FarmerSaleOutcomeController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $outcomes = $request->user()->saleOutcomes()
            ->with(['variety', 'source', 'decision'])
            ->latest('sold_on')
            ->latest('id')
            ->paginate(10, ['*'], 'outcomes_page')
            ->withQueryString();

        $decisions = $request->user()->farmerDecisions()
            ->with(['variety', 'source'])
            ->withSum('activeSaleOutcomes as recorded_weight_kg', 'weight_kg')
            ->withSum('activeSaleOutcomes as recorded_net_income', 'net_income')
            ->latest('decided_at')
            ->latest('id')
            ->paginate(6, ['*'], 'decisions_page')
            ->withQueryString();
        $selectedDecision = null;

        if ($request->filled('farmer_decision_id')) {
            $selectedDecision = $request->user()->farmerDecisions()
                ->with(['variety', 'source'])
                ->withSum('activeSaleOutcomes as recorded_weight_kg', 'weight_kg')
                ->findOrFail($request->integer('farmer_decision_id'));

            if ((float) $selectedDecision->recorded_weight_kg >= (float) $selectedDecision->weight_kg) {
                return redirect()
                    ->route('farmer.outcomes.index')
                    ->with('status', __('farmer.journal.already_covered'));
            }
        }

        return view('pages.farmer-outcomes', [
            'title' => __('farmer.decisions.title'),
            'location' => "M'lang, North Cotabato",
            'outcomes' => $outcomes,
            'varieties' => RiceVariety::query()->active()->where('category', RiceVariety::CATEGORY_PALAY)->orderBy('name')->get(),
            'sources' => MarketSource::query()
                ->whereIn('source_type', ['rice_mill', 'buy_and_sell'])
                ->where('is_demo', $selectedDecision?->data_scope === 'demo')
                ->when($selectedDecision === null, fn ($query) => $query->where('is_active', true))
                ->orderBy('barangay')
                ->orderBy('name')
                ->get(),
            'decisions' => $decisions,
            'selectedDecision' => $selectedDecision,
            'savedDecisionCount' => $request->user()->farmerDecisions()->count(),
            'completedDecisionCount' => $request->user()->farmerDecisions()->whereHas('activeSaleOutcomes')->count(),
            'totalNetIncome' => (float) $request->user()->saleOutcomes()
                ->notVoided()
                ->where('costs_confirmed', true)
                ->sum('net_income'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $decisionReference = validator($request->only('farmer_decision_id'), [
            'farmer_decision_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();
        $decisionForValidation = null;
        $decisionId = $decisionReference['farmer_decision_id'] ?? null;

        if ($decisionId !== null) {
            $decisionForValidation = $request->user()->farmerDecisions()
                ->find($decisionId);

            if ($decisionForValidation === null) {
                throw ValidationException::withMessages([
                    'farmer_decision_id' => __('farmer.journal.decision_unavailable'),
                ]);
            }
        }

        $validated = $request->validate([
            'farmer_decision_id' => ['nullable', 'integer', 'min:1'],
            'rice_variety_id' => $decisionForValidation
                ? ['required', 'integer', Rule::in([$decisionForValidation->rice_variety_id])]
                : [
                    'required',
                    'integer',
                    Rule::exists('rice_varieties', 'id')->where(fn ($query) => $query
                        ->where('is_active', true)
                        ->where('category', RiceVariety::CATEGORY_PALAY)),
                ],
            'market_source_id' => [
                'nullable',
                'integer',
                Rule::exists('market_sources', 'id')->where(fn ($query) => $query
                    ->whereIn('source_type', ['rice_mill', 'buy_and_sell'])
                    ->where('is_demo', $decisionForValidation?->data_scope === 'demo')
                    ->when($decisionForValidation === null, fn ($sourceQuery) => $sourceQuery->where('is_active', true))),
            ],
            'sold_on' => [
                'required',
                'date',
                'before_or_equal:today',
                'after_or_equal:'.($decisionForValidation?->decided_at->toDateString() ?? now()->subYears(2)->toDateString()),
            ],
            'weight_kg' => ['required', 'numeric', 'decimal:0,2', 'min:'.($decisionForValidation ? '0.01' : '1'), 'max:100000'],
            'price_per_kg' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:500'],
            'transport_cost' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'other_deductions' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'followed_advice' => ['nullable', Rule::in(['1', '0', 'unsure'])],
            'decision_preceded_sale' => $decisionForValidation ? ['accepted'] : ['prohibited'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $weight = round((float) $validated['weight_kg'], 2);
        $price = round((float) $validated['price_per_kg'], 2);
        $transport = round((float) $validated['transport_cost'], 2);
        $deductions = round((float) $validated['other_deductions'], 2);
        $actualSource = isset($validated['market_source_id'])
            ? MarketSource::findOrFail($validated['market_source_id'])
            : null;
        $actualSourceDataScope = $actualSource === null
            ? 'unlisted'
            : ($actualSource->is_demo ? 'demo' : 'real');

        DB::transaction(function () use (
            $request,
            $validated,
            $weight,
            $price,
            $transport,
            $deductions,
            $actualSourceDataScope,
        ): void {
            $decision = null;

            $decisionId = $validated['farmer_decision_id'] ?? null;

            if ($decisionId !== null) {
                $decision = $request->user()->farmerDecisions()
                    ->lockForUpdate()
                    ->find($decisionId);

                if ($decision === null) {
                    throw ValidationException::withMessages([
                        'farmer_decision_id' => __('farmer.journal.decision_unavailable'),
                    ]);
                }

                $recordedWeight = round((float) $decision->activeSaleOutcomes()->sum('weight_kg'), 2);
                $remainingWeight = round(max(0, (float) $decision->weight_kg - $recordedWeight), 2);

                if ($weight > $remainingWeight) {
                    throw ValidationException::withMessages([
                        'weight_kg' => __('farmer.journal.remaining_validation', [
                            'weight' => number_format($remainingWeight, 2),
                        ]),
                    ]);
                }

                if (Carbon::parse($validated['sold_on'])->lt($decision->decided_at->copy()->startOfDay())) {
                    throw ValidationException::withMessages([
                        'sold_on' => __('farmer.journal.sale_before_decision'),
                    ]);
                }
            }

            FarmerSaleOutcome::create([
                'user_id' => $request->user()->id,
                'farmer_decision_id' => $decision?->id,
                'rice_variety_id' => $validated['rice_variety_id'],
                'market_source_id' => $validated['market_source_id'] ?? null,
                'sold_on' => $validated['sold_on'],
                'weight_kg' => $weight,
                'price_per_kg' => $price,
                'transport_cost' => $transport,
                'other_deductions' => $deductions,
                'net_income' => round(($weight * $price) - $transport - $deductions, 2),
                'advice_action' => $decision?->advice_action,
                'followed_advice' => $decision ? match ($validated['followed_advice'] ?? 'unsure') {
                    '1' => true,
                    '0' => false,
                    default => null,
                } : null,
                'decision_was_saved_before_sale' => $decision !== null,
                'decision_attestation_version' => $decision ? FarmerSaleOutcome::PRE_SALE_ATTESTATION_VERSION : null,
                'costs_confirmed' => true,
                'actual_source_data_scope' => $actualSourceDataScope,
                'notes' => $validated['notes'] ?? null,
            ]);
        }, 5);

        return redirect()->route('farmer.outcomes.index')->with('status', __('farmer.outcomes.saved'));
    }

    public function voidOutcome(
        Request $request,
        FarmerSaleOutcome $farmerSaleOutcome,
    ): RedirectResponse {
        $ownedOutcome = $request->user()->saleOutcomes()->findOrFail($farmerSaleOutcome->id);
        $validated = $request->validate([
            'voiding_outcome_id' => ['required', 'integer', Rule::in([$ownedOutcome->id])],
            'void_reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $ownedOutcome, $validated): void {
            if ($ownedOutcome->farmer_decision_id !== null) {
                $request->user()->farmerDecisions()
                    ->lockForUpdate()
                    ->findOrFail($ownedOutcome->farmer_decision_id);
            }

            $outcome = $request->user()->saleOutcomes()
                ->lockForUpdate()
                ->findOrFail($ownedOutcome->id);

            abort_if($outcome->voided_at !== null, 404);

            $outcome->update([
                'voided_at' => now(),
                'voided_by_user_id' => $request->user()->id,
                'void_reason' => $validated['void_reason'],
            ]);
        }, 5);

        return redirect()
            ->route('farmer.outcomes.index')
            ->with('status', __('farmer.journal.outcome_voided'));
    }
}
