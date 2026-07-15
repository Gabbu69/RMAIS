<?php

namespace App\Services;

use App\Models\PriceRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class MarketReportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(array $filters): array
    {
        $records = $this->query($filters)->get();
        $isComparable = $records->pluck('rice_variety_id')->unique()->count() === 1
            || ($records->isEmpty() && filled($filters['rice_variety_id'] ?? null));
        $dailyAverages = $isComparable ? $this->dailyAverages($records) : collect();
        $maximumDailyAverage = max(1, (float) ($dailyAverages->max('average') ?? 1));

        return [
            'records' => $records,
            'is_comparable' => $isComparable,
            'data_scope' => $filters['data_scope'],
            'metrics' => [
                'record_count' => $records->count(),
                'average' => $dailyAverages->isEmpty() ? null : round((float) $dailyAverages->avg('average'), 2),
                'minimum' => ! $isComparable || $records->isEmpty() ? null : round((float) $records->min('price_per_kg'), 2),
                'maximum' => ! $isComparable || $records->isEmpty() ? null : round((float) $records->max('price_per_kg'), 2),
                'source_count' => $records->pluck('market_source_id')->unique()->count(),
                'variety_count' => $records->pluck('rice_variety_id')->unique()->count(),
                'latest_date' => $records->max('recorded_on'),
            ],
            'daily_averages' => $dailyAverages->map(fn (array $day) => array_merge($day, [
                'bar_percent' => round(($day['average'] / $maximumDailyAverage) * 100, 1),
            ])),
            'variety_breakdown' => $records
                ->groupBy('rice_variety_id')
                ->map(function (Collection $varietyRecords): array {
                    $daily = $this->dailyAverages($varietyRecords);

                    return [
                        'name' => $varietyRecords->first()?->variety?->name,
                        'category' => $varietyRecords->first()?->variety?->category,
                        'average' => round((float) $daily->avg('average'), 2),
                        'minimum' => round((float) $varietyRecords->min('price_per_kg'), 2),
                        'maximum' => round((float) $varietyRecords->max('price_per_kg'), 2),
                        'records' => $varietyRecords->count(),
                        'days' => $daily->count(),
                        'sources' => $varietyRecords->pluck('market_source_id')->unique()->count(),
                    ];
                })
                ->sortBy('name')
                ->values(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters): Builder
    {
        return PriceRecord::query()
            ->published()
            ->with(['variety', 'source', 'encodedBy'])
            ->whereHas('source', fn (Builder $query) => $query
                ->where('is_demo', $filters['data_scope'] === 'demo'))
            ->when($filters['rice_variety_id'] ?? null, fn (Builder $query, $varietyId) => $query->where('rice_variety_id', $varietyId))
            ->when($filters['source_type'] ?? null, fn (Builder $query, $sourceType) => $query->whereHas('source', fn (Builder $sourceQuery) => $sourceQuery->where('source_type', $sourceType)))
            ->when($filters['from'] ?? null, fn (Builder $query, $from) => $query->whereDate('recorded_on', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, $to) => $query->whereDate('recorded_on', '<=', $to))
            ->orderByDesc('recorded_on')
            ->orderBy('rice_variety_id')
            ->orderBy('market_source_id');
    }

    /**
     * @return Collection<int, array{date: string, average: float, count: int}>
     */
    private function dailyAverages(Collection $records): Collection
    {
        return $records
            ->groupBy(fn (PriceRecord $record) => $record->recorded_on->format('Y-m-d'))
            ->map(fn (Collection $dayRecords, string $date) => [
                'date' => $date,
                'average' => round((float) $dayRecords->avg('price_per_kg'), 2),
                'count' => $dayRecords->count(),
            ])
            ->sortBy('date')
            ->values();
    }
}
