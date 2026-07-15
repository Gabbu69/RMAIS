@extends('layouts.app')

@section('content')
    <section class="space-y-6">
        <div class="page-hero min-h-0">
            <div class="relative z-10 max-w-3xl">
                <p class="page-kicker"><x-icon name="prices" class="h-4 w-4" />{{ __('farmer.calculator.kicker') }}</p>
                <h1 class="hero-title text-3xl sm:text-4xl">{{ __('farmer.calculator.heading') }}</h1>
                <p class="hero-copy">{{ __('farmer.calculator.intro') }}</p>
            </div>
        </div>

        @if ($hasDemoData)
            <div class="notice-warning"><x-icon name="info" class="h-5 w-5 shrink-0" /><span>These are demonstration buyer prices. Do not use them for a real sale.</span></div>
        @endif

        <form class="space-y-5" method="GET" action="{{ route('sell-calculator') }}">
            <input type="hidden" name="calculate" value="1">
            <section class="section-card">
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-sm font-bold">{{ __('farmer.calculator.variety') }}</span>
                        <select class="form-control mt-2" name="rice_variety_id" required>
                            @foreach ($varieties as $variety)
                                <option value="{{ $variety->id }}" @selected($selectedVariety?->id === $variety->id)>{{ $variety->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-sm font-bold">{{ __('farmer.calculator.weight') }}</span>
                        <input class="form-control mt-2" type="number" name="weight_kg" min="1" max="100000" step="0.01" inputmode="decimal" value="{{ $weightKg }}" required>
                    </label>
                </div>
            </section>

            <div class="space-y-3">
                @forelse ($offers as $offer)
                    <article class="section-card {{ $bestOffer && $bestOffer['source_id'] === $offer['source_id'] ? 'border-2 !border-primary' : '' }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                @if ($bestOffer && $bestOffer['source_id'] === $offer['source_id'])
                                    <span class="chip chip-success mb-2">{{ __('farmer.calculator.best') }}</span>
                                @endif
                                <h2 class="text-lg font-extrabold">{{ $offer['source_name'] }}</h2>
                                <p class="mt-1 text-sm text-on-surface-variant dark:text-[#c7cdc3]">{{ $offer['barangay'] }} &middot; {{ $offer['recorded_on']->format('M j, Y') }}</p>
                            </div>
                            <p class="text-2xl font-extrabold"><span class="text-base align-top">&#8369;</span>{{ number_format($offer['price_per_kg'], 2) }}<span class="text-xs">/kg</span></p>
                        </div>

                        @if ($offer['is_stale'])
                            <p class="notice-warning mt-4 text-xs">{{ __('farmer.calculator.stale') }}</p>
                        @endif

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <label class="block">
                                <span class="text-xs font-bold">{{ __('farmer.calculator.transport') }} for this buyer</span>
                                <div class="relative mt-1">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">&#8369;</span>
                                    <input class="form-control !pl-8" type="number" name="transport[{{ $offer['source_id'] }}]" min="0" max="1000000" step="0.01" inputmode="decimal" value="{{ $offer['transport_cost'] }}">
                                </div>
                            </label>
                            <label class="block">
                                <span class="text-xs font-bold">{{ __('farmer.calculator.deductions') }}</span>
                                <div class="relative mt-1">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">&#8369;</span>
                                    <input class="form-control !pl-8" type="number" name="deductions[{{ $offer['source_id'] }}]" min="0" max="1000000" step="0.01" inputmode="decimal" value="{{ $offer['deductions'] }}">
                                </div>
                            </label>
                        </div>

                        @if ($calculated)
                            <div class="mt-4 grid grid-cols-3 gap-2">
                                <div class="data-point"><p class="data-point-label">{{ __('farmer.calculator.gross') }}</p><p class="data-point-value">&#8369;{{ number_format($offer['gross_income'], 2) }}</p></div>
                                <div class="data-point"><p class="data-point-label">{{ __('farmer.calculator.net') }}</p><p class="data-point-value {{ $offer['net_income'] < 0 ? 'text-error' : '' }}">{{ $offer['net_income'] < 0 ? '-' : '' }}&#8369;{{ number_format(abs($offer['net_income']), 2) }}</p></div>
                                <div class="data-point"><p class="data-point-label">{{ __('farmer.calculator.net_per_kg') }}</p><p class="data-point-value {{ $offer['net_per_kg'] < 0 ? 'text-error' : '' }}">{{ $offer['net_per_kg'] < 0 ? '-' : '' }}&#8369;{{ number_format(abs($offer['net_per_kg']), 2) }}</p></div>
                            </div>

                            @auth
                                @if (auth()->user()->hasRole('farmer'))
                                    <a class="link-button mt-4" href="{{ route('farmer.outcomes.index', ['rice_variety_id' => $selectedVariety?->id, 'market_source_id' => $offer['source_id'], 'weight_kg' => $weightKg, 'price_per_kg' => $offer['price_per_kg'], 'transport_cost' => $offer['transport_cost'], 'other_deductions' => $offer['deductions']]) }}">{{ __('farmer.calculator.record_sale') }}</a>
                                @endif
                            @endauth
                        @endif
                    </article>
                @empty
                    <div class="notice-warning">No verified buyer prices are available for this palay type within the last 120 days.</div>
                @endforelse
            </div>

            @if ($offers->isNotEmpty())
                <button class="primary-button w-full" type="submit">{{ __('farmer.calculator.calculate') }}</button>
            @endif
        </form>

        @if ($calculated && ! $bestOffer)
            <div class="notice-warning">{{ __('farmer.calculator.needs_sources') }}</div>
        @endif

        <div class="notice-error text-sm"><x-icon name="info" class="h-5 w-5 shrink-0" /><span>{{ __('farmer.calculator.disclaimer') }}</span></div>
    </section>
@endsection
