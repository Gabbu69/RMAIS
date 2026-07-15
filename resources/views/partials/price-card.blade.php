@php
    $change = $price['change_percent'];
    $changeLabel = $change === null ? 'No baseline' : sprintf('%+.1f%%', $change);
    $trendClass = match (true) {
        $change === null || abs($change) < 0.1 => 'trend-pill-flat',
        $change > 0 => 'trend-pill-up',
        default => 'trend-pill-down',
    };
    $coverageClass = match ($price['coverage']) {
        'High' => 'coverage-badge',
        'Medium' => 'chip chip-warning',
        default => 'chip chip-error',
    };
    $trendStroke = match (true) {
        $change === null || abs($change) < 0.1 => '#819087',
        $change > 0 => '#2e8b57',
        default => '#c2413a',
    };
    $trendSeries = collect($price['trend_series'] ?? [])->values();
    $seriesMinimum = (float) ($trendSeries->min('average') ?? 0);
    $seriesMaximum = (float) ($trendSeries->max('average') ?? 0);
    $seriesRange = $seriesMaximum - $seriesMinimum;
    $seriesIsFlat = $seriesRange < 0.01;
    $seriesCount = $trendSeries->count();
    $chartPoints = $trendSeries->map(function (array $point, int $index) use ($seriesCount, $seriesMaximum, $seriesRange, $seriesIsFlat): array {
        $x = $seriesCount <= 1 ? 50 : 4 + (($index / ($seriesCount - 1)) * 92);
        $y = $seriesIsFlat
            ? 22.5
            : 37 - ((((float) $point['average'] - ($seriesMaximum - $seriesRange)) / $seriesRange) * 29);

        return ['x' => round($x, 1), 'y' => round($y, 1)] + $point;
    });
    $pointList = $chartPoints->map(fn (array $point) => $point['x'].','.$point['y'])->implode(' ');
@endphp

<article class="market-card group" data-price-card>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <span class="category-badge"><x-icon name="sprout" class="h-3.5 w-3.5" />{{ $price['category_label'] }}</span>
            <h3 class="mt-3 truncate text-lg font-extrabold tracking-[-0.02em]">{{ $price['name'] }}</h3>
            <p class="mt-1 flex flex-wrap items-center gap-1.5 text-xs font-medium text-on-surface-variant dark:text-[#aebdb3]">
                <span>{{ $price['recorded_on']->format('M j, Y') }}</span>
                @if ($price['is_demo'])
                    <span aria-hidden="true">·</span><span class="font-bold text-secondary dark:text-[#f3c35d]">Demo dataset</span>
                @endif
            </p>
        </div>
        <span class="{{ $coverageClass }} shrink-0">
            @if ($price['coverage'] === 'High')<span class="coverage-dot"></span>@endif
            {{ $price['coverage'] }} coverage
        </span>
    </div>

    <div class="mt-5 flex items-end justify-between gap-4">
        <p class="text-[2rem] font-extrabold leading-none tracking-[-0.04em] text-on-surface dark:text-white">
            <span class="text-lg align-top">₱</span>{{ number_format($price['price'], 2) }}<span class="ml-1 text-xs font-bold tracking-normal text-on-surface-variant">/kg</span>
        </p>
        <span class="trend-pill {{ $trendClass }}">{{ $changeLabel }}</span>
    </div>

    <div class="mt-4 overflow-hidden rounded-2xl bg-gradient-to-r from-surface-container-low to-transparent px-3 py-2 dark:from-white/[0.04]">
        <div class="mb-1 flex items-center justify-between gap-2 text-[11px] font-semibold text-on-surface-variant">
            <span>Observed daily averages</span>
            <span>{{ $seriesCount > 1 ? $seriesCount.' days' : 'Awaiting history' }}</span>
        </div>
        <svg class="h-11 w-full" viewBox="0 0 100 44" preserveAspectRatio="none" role="img" aria-label="Observed daily average price history for {{ $price['name'] }}">
            <title>{{ $seriesCount > 1 ? 'Actual daily averages from '.$trendSeries->first()['date'].' to '.$trendSeries->last()['date'] : 'Only one observed day is available' }}</title>
            <path d="M4 38H96" stroke="currentColor" stroke-opacity=".08" stroke-dasharray="3 4" />
            @if ($seriesCount > 1)
                <polyline points="{{ $pointList }}" fill="none" stroke="{{ $trendStroke }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
            @endif
            @foreach ($chartPoints as $point)
                <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="2.5" fill="{{ $trendStroke }}" vector-effect="non-scaling-stroke" />
            @endforeach
        </svg>
    </div>

    <div class="mt-4 grid grid-cols-3 gap-2">
        <div class="data-point">
            <p class="data-point-label">Sources</p>
            <p class="data-point-value">{{ $price['source_count'] }}</p>
        </div>
        <div class="data-point">
            <p class="data-point-label">Evidence</p>
            <p class="data-point-value">{{ $price['trend_evidence'] }}</p>
        </div>
        <div class="data-point">
            <p class="data-point-label">Compared days</p>
            <p class="data-point-value">{{ $price['comparison_day_count'] }}</p>
        </div>
    </div>

    @if ($price['sources']->isNotEmpty())
        <details class="mt-4 border-t border-outline-variant/70 pt-4 dark:border-white/10">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-primary dark:text-[#9bd39e]">
                <span class="inline-flex items-center gap-2"><x-icon name="sources" class="h-4 w-4" />Source breakdown</span>
                <span class="text-lg leading-none transition group-open:rotate-45">+</span>
            </summary>
            <div class="mt-3 space-y-2">
                @foreach ($price['sources'] as $source)
                    <div class="flex items-center justify-between gap-3 rounded-2xl bg-surface-container-low px-3 py-2.5 text-xs dark:bg-black/10">
                        <span class="min-w-0">
                            <span class="block truncate font-bold text-on-surface dark:text-white">{{ $source['name'] }}</span>
                            <span class="mt-0.5 block text-on-surface-variant">{{ $source['barangay'] }}</span>
                        </span>
                        <span class="shrink-0 font-extrabold">₱{{ number_format($source['price'], 2) }}</span>
                    </div>
                @endforeach
            </div>
        </details>
    @endif
</article>
