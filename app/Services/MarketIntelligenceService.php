<?php

namespace App\Services;

use App\Models\PriceRecord;
use App\Models\RiceVariety;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class MarketIntelligenceService
{
    public const ALGORITHM_VERSION = 'market-intelligence-v1';

    public const STALE_AFTER_DAYS = 14;

    public const MAX_PUBLIC_HISTORY_DAYS = 120;

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function priceSummaries(?string $category = null): Collection
    {
        $varieties = RiceVariety::query()
            ->active()
            ->when($category, fn (Builder $query) => $query->where('category', $category))
            ->with(['priceRecords' => fn ($query) => $query
                ->published()
                ->whereDate('recorded_on', '>=', now()->subDays(self::MAX_PUBLIC_HISTORY_DAYS))
                ->whereHas('source', fn (Builder $sourceQuery) => $sourceQuery->active())
                ->with('source')
                ->orderByDesc('recorded_on')])
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return $varieties
            ->map(fn (RiceVariety $variety) => $this->summaryFor($variety))
            ->filter()
            ->values();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function summaryFor(
        RiceVariety $variety,
        ?string $requiredDataScope = null,
        bool $includeEvidence = false,
    ): ?array {
        $records = $variety->relationLoaded('priceRecords')
            ? $variety->priceRecords
            : $variety->priceRecords()
                ->published()
                ->whereDate('recorded_on', '>=', now()->subDays(self::MAX_PUBLIC_HISTORY_DAYS))
                ->whereHas('source', fn (Builder $query) => $query->active())
                ->with('source')
                ->orderByDesc('recorded_on')
                ->get();

        $records = $records->filter(fn (PriceRecord $record) => $record->status === 'published'
            && $record->voided_at === null
            && $record->source?->is_active === true);

        $realRecords = $records->reject(fn (PriceRecord $record) => $record->source?->is_demo === true);
        $dataScope = in_array($requiredDataScope, ['real', 'demo'], true)
            ? $requiredDataScope
            : ($realRecords->isNotEmpty() ? 'real' : 'demo');
        $records = $dataScope === 'real'
            ? $realRecords->values()
            : $records->filter(fn (PriceRecord $record) => $record->source?->is_demo === true)->values();

        if ($records->isEmpty()) {
            return null;
        }

        $dailyAverages = $records
            ->groupBy(fn (PriceRecord $record) => $record->recorded_on->format('Y-m-d'))
            ->map(fn (Collection $dayRecords) => round((float) $dayRecords->avg('price_per_kg'), 2))
            ->sortKeys();

        $latestDateKey = (string) $dailyAverages->keys()->last();
        $latestDate = Carbon::parse($latestDateKey)->startOfDay();
        $latestAverage = (float) $dailyAverages->get($latestDateKey);
        $latestRecords = $records->filter(
            fn (PriceRecord $record) => $record->recorded_on->isSameDay($latestDate)
        );

        $comparisonStart = $latestDate->copy()->subDays(7);
        $comparisonDailyAverages = $dailyAverages->filter(
            fn (float $average, string $date) => $date < $latestDateKey && $date >= $comparisonStart->format('Y-m-d')
        );
        $comparisonRecords = $records->filter(fn (PriceRecord $record) => $record->recorded_on->lt($latestDate)
            && $record->recorded_on->gte($comparisonStart)
        );
        $comparisonAverage = $comparisonDailyAverages->isNotEmpty()
            ? (float) $comparisonDailyAverages->avg()
            : null;
        $changePercent = $comparisonAverage !== null && $comparisonAverage > 0
            ? round((($latestAverage - $comparisonAverage) / $comparisonAverage) * 100, 1)
            : null;

        $recentStart = $latestDate->copy()->subDays(29)->format('Y-m-d');
        $recentDailyAverages = $dailyAverages->filter(
            fn (float $average, string $date) => $date >= $recentStart
        );
        $recentRecords = $records->filter(
            fn (PriceRecord $record) => $record->recorded_on->gte($latestDate->copy()->subDays(29))
        );
        $latestSourceIds = $latestRecords->pluck('market_source_id')->unique();
        $comparisonSourceIds = $comparisonRecords->pluck('market_source_id')->unique();
        $sourceCount = $latestSourceIds->count();
        $matchedSourceCount = $latestSourceIds->intersect($comparisonSourceIds)->count();
        $freshnessDays = (int) floor($latestDate->diffInDays(now()->startOfDay(), true));

        $coverage = match (true) {
            $freshnessDays > self::STALE_AFTER_DAYS => 'Stale',
            $sourceCount >= 3 && $freshnessDays <= 7 => 'High',
            $sourceCount >= 2 => 'Medium',
            default => 'Low',
        };
        $trendEvidence = match (true) {
            $comparisonDailyAverages->isEmpty() => 'Insufficient',
            $matchedSourceCount < 2 => 'Low',
            $comparisonDailyAverages->count() >= 3 && $coverage === 'High' => 'High',
            default => 'Medium',
        };
        $confidence = match (true) {
            $coverage === 'Stale' || in_array($trendEvidence, ['Insufficient', 'Low'], true) => 'Low',
            $coverage === 'High' && $trendEvidence === 'High' => 'High',
            default => 'Medium',
        };
        $trend = match (true) {
            $changePercent === null => 'Not enough history',
            $changePercent >= 1 => 'Increasing',
            $changePercent <= -1 => 'Decreasing',
            default => 'Stable',
        };

        $summary = [
            'variety_id' => $variety->id,
            'variety_slug' => $variety->slug,
            'category' => $variety->category,
            'category_label' => $variety->category === RiceVariety::CATEGORY_PALAY ? 'Palay' : 'Milled Rice',
            'name' => $variety->name,
            'price' => $latestAverage,
            'change_percent' => $changePercent,
            'trend' => $trend,
            'confidence' => $confidence,
            'coverage' => $coverage,
            'trend_evidence' => $trendEvidence,
            'source_count' => $sourceCount,
            'comparison_day_count' => $comparisonDailyAverages->count(),
            'comparison_source_count' => $comparisonSourceIds->count(),
            'matched_source_count' => $matchedSourceCount,
            'comparison_start' => $comparisonDailyAverages->isEmpty()
                ? null
                : Carbon::parse((string) $comparisonDailyAverages->keys()->first()),
            'comparison_end' => $comparisonDailyAverages->isEmpty()
                ? null
                : Carbon::parse((string) $comparisonDailyAverages->keys()->last()),
            'record_count_30d' => $recentRecords->count(),
            'average_30d' => $recentDailyAverages->isEmpty() ? null : round((float) $recentDailyAverages->avg(), 2),
            'minimum_30d' => $recentRecords->isEmpty() ? null : round((float) $recentRecords->min('price_per_kg'), 2),
            'maximum_30d' => $recentRecords->isEmpty() ? null : round((float) $recentRecords->max('price_per_kg'), 2),
            'recorded_on' => $latestDate,
            'freshness_days' => $freshnessDays,
            'data_scope' => $dataScope,
            'is_demo' => $dataScope === 'demo',
            'sources' => $latestRecords
                ->map(fn (PriceRecord $record) => [
                    'price_record_id' => $record->id,
                    'id' => $record->source?->id,
                    'name' => $record->source?->name,
                    'type' => $record->source?->source_type,
                    'barangay' => $record->source?->barangay,
                    'price' => (float) $record->price_per_kg,
                ])
                ->filter(fn (array $source) => $source['id'] !== null)
                ->values(),
        ];

        if ($includeEvidence) {
            $summary['daily_averages'] = $dailyAverages->all();
            $summary['evidence_records'] = $records
                ->map(fn (PriceRecord $record) => [
                    'price_record_id' => $record->id,
                    'source_id' => $record->market_source_id,
                    'source_name' => $record->source?->name,
                    'source_type' => $record->source?->source_type,
                    'price_per_kg' => (float) $record->price_per_kg,
                    'recorded_on' => $record->recorded_on->toDateString(),
                    'collection_method' => $record->collection_method,
                    'verification_status' => $record->verification_status,
                    'verified_by_user_id' => $record->verified_by_user_id,
                    'verified_at' => $record->verified_at?->toIso8601String(),
                    'reference_number' => $record->reference_number,
                    'updated_at' => $record->updated_at->toIso8601String(),
                ])
                ->values()
                ->all();
        }

        return $summary;
    }

    /**
     * @param  array<string, mixed>|null  $summary
     * @return array<string, mixed>
     */
    public function adviceFor(?array $summary): array
    {
        $methodology = 'Rule-based decision support using the latest active-source average compared with equal-weight daily market averages from the preceding seven calendar days. Demo and verified field data are never mixed.';

        if ($summary === null) {
            return [
                'action_code' => 'collect_more_data',
                'action' => 'Collect More Data',
                'farmer_message' => 'No published price is available yet. Ask the administrator to record verified local prices before making a selling decision.',
                'buyer_message' => 'Wait for verified local price entries before making a large purchase.',
                'reason' => 'A recommendation needs current published observations and comparable history.',
                'confidence' => 'Insufficient',
                'data_scope' => 'none',
                'methodology' => $methodology,
            ];
        }

        $base = [
            'data_scope' => $summary['data_scope'],
            'methodology' => $methodology,
        ];

        if ($summary['freshness_days'] > self::STALE_AFTER_DAYS) {
            return $base + [
                'action_code' => 'refresh_market_data',
                'action' => 'Refresh Market Data',
                'farmer_message' => 'Collect or confirm current prices before deciding whether to sell.',
                'buyer_message' => 'Confirm current seller prices before purchasing because the board is out of date.',
                'reason' => sprintf(
                    'The latest %s observation is %d days old, beyond the %d-day freshness limit.',
                    $summary['name'],
                    $summary['freshness_days'],
                    self::STALE_AFTER_DAYS,
                ),
                'confidence' => 'Insufficient',
            ];
        }

        if ($summary['source_count'] < 2) {
            return $base + [
                'action_code' => 'compare_sources_first',
                'action' => 'Compare Sources First',
                'farmer_message' => 'Check another mill or buyer before selling because one source does not represent the local market.',
                'buyer_message' => 'Compare at least two sellers before treating the observation as a market price.',
                'reason' => sprintf(
                    'The latest %s price is based on only %d source.',
                    $summary['name'],
                    $summary['source_count'],
                ),
                'confidence' => 'Low',
            ];
        }

        if ($summary['change_percent'] === null) {
            return $base + [
                'action_code' => 'collect_more_history',
                'action' => 'Collect More History',
                'farmer_message' => 'Compare current buyers, but do not infer a trend until another collection date is available.',
                'buyer_message' => 'Use the current source comparison only; there is not enough recent history to claim a direction.',
                'reason' => sprintf(
                    '%s has %d current sources but no published comparison day within the previous seven days.',
                    $summary['name'],
                    $summary['source_count'],
                ),
                'confidence' => 'Insufficient',
            ];
        }

        if ($summary['matched_source_count'] < 2) {
            return $base + [
                'action_code' => 'collect_comparable_history',
                'action' => 'Collect Comparable History',
                'farmer_message' => 'Recheck the same buyers before interpreting the apparent movement.',
                'buyer_message' => 'Compare the same sellers across collection dates before treating the change as a trend.',
                'reason' => sprintf(
                    'Only %d source overlaps between the current collection and comparison period, so source changes may explain the movement.',
                    $summary['matched_source_count'],
                ),
                'confidence' => 'Low',
            ];
        }

        $change = (float) $summary['change_percent'];
        $comparisonDescription = sprintf(
            '%d daily market average%s from %s to %s, with %d matched sources',
            $summary['comparison_day_count'],
            $summary['comparison_day_count'] === 1 ? '' : 's',
            $summary['comparison_start']->format('M j'),
            $summary['comparison_end']->format('M j'),
            $summary['matched_source_count'],
        );

        if ($change >= 1.5) {
            return $base + [
                'action_code' => 'wait_and_monitor',
                'action' => 'Wait and Monitor',
                'farmer_message' => 'If cash is not urgent, monitor the next update or sell only a portion while comparing buyers.',
                'buyer_message' => 'Buy only the amount currently needed while recent prices are higher.',
                'reason' => sprintf('%s increased by %.1f%% versus %s.', $summary['name'], $change, $comparisonDescription),
                'confidence' => $summary['confidence'],
            ];
        }

        if ($change <= -1.5) {
            return $base + [
                'action_code' => 'consider_selling_soon',
                'action' => 'Consider Selling Soon',
                'farmer_message' => 'Compare today\'s buyers and consider selling part of the harvest if further decline would affect your target income.',
                'buyer_message' => 'Recent prices are lower; compare active sources before buying larger quantities.',
                'reason' => sprintf('%s decreased by %.1f%% versus %s.', $summary['name'], abs($change), $comparisonDescription),
                'confidence' => $summary['confidence'],
            ];
        }

        return $base + [
            'action_code' => 'compare_buyers_first',
            'action' => 'Compare Buyers First',
            'farmer_message' => 'Prices are relatively stable, so buyer-to-buyer differences may matter more than waiting for market movement.',
            'buyer_message' => 'Prices are relatively stable. Compare source prices and buy according to your current need.',
            'reason' => sprintf('%s changed by only %.1f%% versus %s.', $summary['name'], abs($change), $comparisonDescription),
            'confidence' => $summary['confidence'],
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function latestRetailOffers(): Collection
    {
        $baseQuery = PriceRecord::query()
            ->published()
            ->whereDate('recorded_on', '>=', now()->subDays(self::MAX_PUBLIC_HISTORY_DAYS))
            ->whereHas('variety', fn (Builder $query) => $query
                ->active()
                ->where('category', RiceVariety::CATEGORY_MILLED_RICE))
            ->whereHas('source', fn (Builder $query) => $query
                ->active()
                ->where('source_type', 'retailer'));

        $hasRealData = (clone $baseQuery)
            ->whereHas('source', fn (Builder $query) => $query->where('is_demo', false))
            ->exists();

        return $baseQuery
            ->whereHas('source', fn (Builder $query) => $query->where('is_demo', ! $hasRealData))
            ->with(['variety', 'source'])
            ->orderByDesc('recorded_on')
            ->orderByDesc('created_at')
            ->get()
            ->unique(fn (PriceRecord $record) => $record->rice_variety_id.'-'.$record->market_source_id)
            ->map(fn (PriceRecord $record) => [
                'variety' => $record->variety->name,
                'source' => $record->source->name,
                'barangay' => $record->source->barangay,
                'price' => (float) $record->price_per_kg,
                'recorded_on' => $record->recorded_on,
                'is_demo' => $record->source->is_demo,
            ])
            ->sortBy('price')
            ->values();
    }
}
