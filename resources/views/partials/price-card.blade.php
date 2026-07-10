@php
    $change = $price['change_percent'];
    $changeLabel = $change === null ? 'No earlier data' : sprintf('%+.1f%%', $change);
    $confidenceClass = match ($price['confidence']) {
        'High' => 'chip-success',
        'Medium' => 'chip-warning',
        default => 'chip-error',
    };
@endphp

<article class="section-card" data-price-card>
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-secondary">{{ $price['category_label'] }}</p>
            <h3 class="mt-1 text-base font-semibold">{{ $price['name'] }}</h3>
            <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">
                Updated {{ $price['recorded_on']->format('M j, Y') }}
                @if ($price['is_demo'])
                    · Demo
                @endif
            </p>
        </div>
        <span class="chip {{ $confidenceClass }}">{{ $price['confidence'] }}</span>
    </div>
    <div class="mt-4 flex items-end justify-between gap-3">
        <p class="text-2xl font-bold tracking-tight">₱{{ number_format($price['price'], 2) }}<span class="text-sm font-semibold text-on-surface-variant dark:text-[#c7cdc3]">/kg</span></p>
        <p class="text-sm font-semibold {{ $change !== null && $change < 0 ? 'text-error' : 'text-primary dark:text-[#91d78a]' }}">{{ $changeLabel }}</p>
    </div>
    <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-on-surface-variant dark:text-[#c7cdc3]">
        <span>Trend: {{ $price['trend'] }}</span>
        <span class="text-right">Sources: {{ $price['source_count'] }}</span>
    </div>
    @if ($price['sources']->isNotEmpty())
        <details class="mt-4 border-t border-outline-variant/50 pt-3 text-sm dark:border-white/10">
            <summary class="cursor-pointer font-semibold text-primary dark:text-[#91d78a]">View source prices</summary>
            <div class="mt-3 space-y-2">
                @foreach ($price['sources'] as $source)
                    <div class="flex items-start justify-between gap-3 text-xs">
                        <span>
                            <span class="block font-semibold text-on-surface dark:text-[#f2f4ef]">{{ $source['name'] }}</span>
                            <span class="mt-0.5 block text-on-surface-variant dark:text-[#c7cdc3]">{{ $source['barangay'] }}</span>
                        </span>
                        <span class="shrink-0 font-semibold">₱{{ number_format($source['price'], 2) }}/kg</span>
                    </div>
                @endforeach
            </div>
        </details>
    @endif
</article>
