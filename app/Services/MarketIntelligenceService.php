<?php

namespace App\Services;

use App\Models\PriceRecord;
use App\Models\RiceVariety;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class MarketIntelligenceService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function priceSummaries(?string $category = null): Collection
    {
        $varieties = RiceVariety::query()
            ->active()
            ->when($category, fn ($query) => $query->where('category', $category))
            ->with(['priceRecords' => fn ($query) => $query
                ->published()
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
    public function summaryFor(RiceVariety $variety): ?array
    {
        $records = $variety->relationLoaded('priceRecords')
            ? $variety->priceRecords
            : $variety->priceRecords()->published()->with('source')->orderByDesc('recorded_on')->get();

        if ($records->isEmpty()) {
            return null;
        }

        $dailyAverages = $records
            ->groupBy(fn (PriceRecord $record) => $record->recorded_on->format('Y-m-d'))
            ->map(fn (Collection $dayRecords) => round((float) $dayRecords->avg('price_per_kg'), 2))
            ->sortKeys();

        $latestDateKey = (string) $dailyAverages->keys()->last();
        $latestDate = $records->first(
            fn (PriceRecord $record) => $record->recorded_on->format('Y-m-d') === $latestDateKey
        )?->recorded_on;

        if (! $latestDate instanceof CarbonInterface) {
            return null;
        }

        $latestAverage = (float) $dailyAverages->get($latestDateKey);
        $latestRecords = $records->filter(
            fn (PriceRecord $record) => $record->recorded_on->isSameDay($latestDate)
        );
        $comparisonRecords = $records->filter(fn (PriceRecord $record) =>
            $record->recorded_on->lt($latestDate)
            && $record->recorded_on->gte($latestDate->copy()->subDays(7))
        );

        $comparisonAverage = $comparisonRecords->isNotEmpty()
            ? (float) $comparisonRecords->avg('price_per_kg')
            : (float) ($dailyAverages->except($latestDateKey)->last() ?? 0);

        $changePercent = $comparisonAverage > 0
            ? round((($latestAverage - $comparisonAverage) / $comparisonAverage) * 100, 1)
            : null;

        $recentRecords = $records->filter(
            fn (PriceRecord $record) => $record->recorded_on->gte($latestDate->copy()->subDays(29))
        );
        $sourceCount = $latestRecords->pluck('market_source_id')->unique()->count();
        $freshnessDays = $latestDate->copy()->startOfDay()->diffInDays(now()->startOfDay());
        $confidence = match (true) {
            $sourceCount >= 3 && $freshnessDays <= 7 => 'High',
            $sourceCount >= 2 && $freshnessDays <= 14 => 'Medium',
            default => 'Low',
        };
        $trend = match (true) {
            $changePercent === null => 'New',
            $changePercent >= 1 => 'Increasing',
            $changePercent <= -1 => 'Decreasing',
            default => 'Stable',
        };

        return [
            'variety_id' => $variety->id,
            'variety_slug' => $variety->slug,
            'category' => $variety->category,
            'category_label' => $variety->category === RiceVariety::CATEGORY_PALAY ? 'Palay' : 'Milled Rice',
            'name' => $variety->name,
            'price' => $latestAverage,
            'change_percent' => $changePercent,
            'trend' => $trend,
            'confidence' => $confidence,
            'source_count' => $sourceCount,
            'record_count_30d' => $recentRecords->count(),
            'average_30d' => round((float) $recentRecords->avg('price_per_kg'), 2),
            'minimum_30d' => round((float) $recentRecords->min('price_per_kg'), 2),
            'maximum_30d' => round((float) $recentRecords->max('price_per_kg'), 2),
            'recorded_on' => $latestDate,
            'freshness_days' => $freshnessDays,
            'is_demo' => $latestRecords->contains(fn (PriceRecord $record) => $record->source?->is_demo),
            'sources' => $latestRecords
                ->map(fn (PriceRecord $record) => [
                    'id' => $record->source?->id,
                    'name' => $record->source?->name,
                    'type' => $record->source?->source_type,
                    'barangay' => $record->source?->barangay,
                    'price' => (float) $record->price_per_kg,
                ])
                ->filter(fn (array $source) => $source['id'] !== null)
                ->values(),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $summary
     * @return array<string, mixed>
     */
    public function adviceFor(?array $summary): array
    {
        $methodology = 'Rule-based decision support using the latest source average compared with the previous seven days.';

        if ($summary === null) {
            return [
                'action' => 'Collect More Data',
                'farmer_message' => 'No published price is available yet. Ask the administrator to record verified local prices before making a selling decision.',
                'buyer_message' => 'Wait for verified local price entries before making a large purchase.',
                'reason' => 'A recommendation needs at least one current and one earlier published observation.',
                'confidence' => 'Insufficient',
                'methodology' => $methodology,
            ];
        }

        if ($summary['source_count'] < 2 || $summary['change_percent'] === null) {
            return [
                'action' => 'Compare Sources First',
                'farmer_message' => 'Check another mill or buyer before selling because the current signal has limited source coverage.',
                'buyer_message' => 'Compare at least two sellers and avoid treating one observation as the municipal market price.',
                'reason' => sprintf(
                    'The latest %s price is based on %d source%s, which is not enough for a strong market signal.',
                    $summary['name'],
                    $summary['source_count'],
                    $summary['source_count'] === 1 ? '' : 's',
                ),
                'confidence' => 'Low',
                'methodology' => $methodology,
            ];
        }

        $change = (float) $summary['change_percent'];

        if ($change >= 1.5) {
            return [
                'action' => 'Wait and Monitor',
                'farmer_message' => 'If cash is not urgent, monitor the next update or sell only a portion while comparing buyers.',
                'buyer_message' => 'Buy only the amount currently needed while prices are moving upward.',
                'reason' => sprintf('%s increased by %.1f%% versus the previous seven-day comparison period.', $summary['name'], $change),
                'confidence' => $summary['confidence'],
                'methodology' => $methodology,
            ];
        }

        if ($change <= -1.5) {
            return [
                'action' => 'Consider Selling Soon',
                'farmer_message' => 'Compare today’s buyers and consider selling part of the harvest if further decline would affect your target income.',
                'buyer_message' => 'Prices are lower than the recent comparison period; compare sources before buying larger quantities.',
                'reason' => sprintf('%s decreased by %.1f%% versus the previous seven-day comparison period.', $summary['name'], abs($change)),
                'confidence' => $summary['confidence'],
                'methodology' => $methodology,
            ];
        }

        return [
            'action' => 'Compare Buyers First',
            'farmer_message' => 'Prices are relatively stable, so buyer-to-buyer differences may matter more than waiting for a market movement.',
            'buyer_message' => 'Prices are relatively stable. Compare source prices and buy according to your current need.',
            'reason' => sprintf('%s changed by only %.1f%% versus the previous seven-day comparison period.', $summary['name'], abs($change)),
            'confidence' => $summary['confidence'],
            'methodology' => $methodology,
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function latestRetailOffers(): Collection
    {
        return PriceRecord::query()
            ->published()
            ->whereHas('variety', fn ($query) => $query
                ->active()
                ->where('category', RiceVariety::CATEGORY_MILLED_RICE))
            ->whereHas('source', fn ($query) => $query
                ->active()
                ->where('source_type', 'retailer'))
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
