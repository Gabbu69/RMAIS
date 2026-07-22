@extends('layouts.app')

@section('content')
    @php
        $adjustUrl = route('sell-calculator', [
            'rice_variety_id' => $selectedVariety?->id,
            'weight_kg' => $weightKg,
            'transport' => $offers->mapWithKeys(fn ($offer) => [$offer['source_id'] => $offer['transport_cost']])->all(),
            'deductions' => $offers->mapWithKeys(fn ($offer) => [$offer['source_id'] => $offer['deductions']])->all(),
        ]);
    @endphp
    <section class="space-y-6">
        <div class="page-hero min-h-0">
            <div class="relative z-10 max-w-3xl">
                <p class="page-kicker"><x-icon name="prices" class="h-4 w-4" />{{ __('farmer.calculator.kicker') }}</p>
                <h1 class="hero-title text-3xl sm:text-4xl">{{ __('farmer.calculator.heading') }}</h1>
                <p class="hero-copy">{{ __('farmer.calculator.intro') }}</p>
            </div>
        </div>

        @if ($hasDemoData)
            <div class="notice-warning"><x-icon name="info" class="h-5 w-5 shrink-0" /><span>{{ __('farmer.calculator.demo_warning') }}</span></div>
        @endif

        <form id="buyer-calculator" method="GET" action="{{ route('sell-calculator') }}">
            <input type="hidden" name="calculate" value="1">
            <section class="section-card">
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-sm font-bold">{{ __('farmer.calculator.variety') }}</span>
                        <select class="form-control mt-2" name="rice_variety_id" required @disabled($calculated)>
                            @foreach ($varieties as $variety)
                                <option value="{{ $variety->id }}" @selected($selectedVariety?->id === $variety->id)>{{ $variety->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-sm font-bold">{{ __('farmer.calculator.weight') }}</span>
                        <input class="form-control mt-2" type="number" name="weight_kg" min="1" max="100000" step="0.01" inputmode="decimal" value="{{ $weightKg }}" required @readonly($calculated)>
                    </label>
                </div>
            </section>
        </form>

        @if ($offers->isNotEmpty())
            <section class="soft-card">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[0.12em] text-secondary">{{ __('farmer.calculator.saved_guidance') }}</p>
                        <h2 class="mt-2 text-xl font-extrabold">{{ __('farmer.advice_actions.'.$marketAdvice['action_code']) }}</h2>
                    </div>
                    <span class="chip">{{ __('farmer.confidence_levels.'.strtolower($marketAdvice['confidence'])) }} {{ __('farmer.calculator.evidence') }}</span>
                </div>
                <p class="mt-3 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">{{ $marketAdviceReason }}</p>
            </section>
        @endif

        <div class="space-y-3">
            @forelse ($offers as $offer)
                <article class="section-card {{ $bestOffer && $bestOffer['source_id'] === $offer['source_id'] ? 'border-2 !border-primary' : '' }}" aria-labelledby="buyer-offer-{{ $offer['source_id'] }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                @if ($bestOffer && $bestOffer['source_id'] === $offer['source_id'])
                                    <span class="chip chip-success mb-2">{{ __('farmer.calculator.best') }}</span>
                                @endif
                                <h2 class="text-lg font-extrabold" id="buyer-offer-{{ $offer['source_id'] }}">{{ $offer['source_name'] }}</h2>
                                <p class="mt-1 text-sm text-on-surface-variant dark:text-[#c7cdc3]">{{ $offer['barangay'] }} &middot; {{ $offer['recorded_on']->translatedFormat('M j, Y') }}</p>
                            </div>
                            <p class="text-2xl font-extrabold"><span class="text-base align-top">&#8369;</span>{{ number_format($offer['price_per_kg'], 2) }}<span class="text-xs">/kg</span></p>
                        </div>

                        @if ($offer['is_stale'])
                            <p class="notice-warning mt-4 text-xs">{{ __('farmer.calculator.stale') }}</p>
                        @endif

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <label class="block">
                                <span class="text-xs font-bold">{{ __('farmer.calculator.for_buyer', ['field' => __('farmer.calculator.transport'), 'buyer' => $offer['source_name']]) }}</span>
                                <div class="relative mt-1">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">&#8369;</span>
                                    <input class="form-control !pl-8" form="buyer-calculator" type="number" name="transport[{{ $offer['source_id'] }}]" min="0" max="1000000" step="0.01" inputmode="decimal" value="{{ $offer['transport_cost'] }}" @readonly($calculated)>
                                </div>
                            </label>
                            <label class="block">
                                <span class="text-xs font-bold">{{ __('farmer.calculator.for_buyer', ['field' => __('farmer.calculator.deductions'), 'buyer' => $offer['source_name']]) }}</span>
                                <div class="relative mt-1">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">&#8369;</span>
                                    <input class="form-control !pl-8" form="buyer-calculator" type="number" name="deductions[{{ $offer['source_id'] }}]" min="0" max="1000000" step="0.01" inputmode="decimal" value="{{ $offer['deductions'] }}" @readonly($calculated)>
                                </div>
                            </label>
                        </div>

                        @if ($calculated)
                            <div class="mt-4 grid gap-2 sm:grid-cols-3">
                                <div class="data-point"><p class="data-point-label">{{ __('farmer.calculator.gross') }}</p><p class="data-point-value break-words tabular-nums">&#8369;{{ number_format($offer['gross_income'], 2) }}</p></div>
                                <div class="data-point"><p class="data-point-label">{{ __('farmer.calculator.net') }}</p><p class="data-point-value break-words tabular-nums">{{ $offer['net_income'] < 0 ? '-' : '' }}&#8369;{{ number_format(abs($offer['net_income']), 2) }}</p></div>
                                <div class="data-point"><p class="data-point-label">{{ __('farmer.calculator.net_per_kg') }}</p><p class="data-point-value break-words tabular-nums">{{ $offer['net_per_kg'] < 0 ? '-' : '' }}&#8369;{{ number_format(abs($offer['net_per_kg']), 2) }}</p></div>
                            </div>

                            @auth
                                @if (auth()->user()->hasRole('farmer'))
                                    <form class="mt-4 rounded-2xl border border-outline-variant/70 bg-surface-container-low p-4 dark:border-white/10 dark:bg-white/[0.03]" method="POST" action="{{ route('farmer.decisions.store') }}">
                                        @csrf
                                        <input type="hidden" name="rice_variety_id" value="{{ $selectedVariety?->id }}">
                                        <input type="hidden" name="market_source_id" value="{{ $offer['source_id'] }}">
                                        <input type="hidden" name="price_record_id" value="{{ $offer['price_record_id'] }}">
                                        <input type="hidden" name="calculation_version" value="{{ $calculationVersions->get($offer['source_id']) }}">
                                        <input type="hidden" name="weight_kg" value="{{ $weightKg }}">
                                        <input type="hidden" name="transport_cost" value="{{ $offer['transport_cost'] }}">
                                        <input type="hidden" name="other_deductions" value="{{ $offer['deductions'] }}">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="max-w-xl">
                                                <p class="text-sm font-extrabold">{{ __('farmer.calculator.save_decision') }}</p>
                                                <p class="mt-1 text-xs leading-5 text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.calculator.save_decision_help') }}</p>
                                            </div>
                                            <button class="secondary-button shrink-0" type="submit" aria-label="{{ __('farmer.calculator.save_for_buyer', ['buyer' => $offer['source_name']]) }}">{{ __('farmer.calculator.save') }}</button>
                                        </div>
                                        @if ($offer['is_demo'])
                                            <p class="mt-3 text-xs leading-5 text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.research.demo_excluded') }}</p>
                                        @else
                                            <label class="mt-3 flex items-start gap-2 text-xs leading-5 text-on-surface-variant dark:text-[#c7cdc3]">
                                                <input class="mt-1 h-4 w-4 rounded border-outline-variant text-primary" type="checkbox" name="research_consent" value="1">
                                                <span>{{ __('farmer.research.consent_decision') }}</span>
                                            </label>
                                        @endif
                                    </form>
                                @endif
                            @endauth
                        @endif
                    </article>
            @empty
                <div class="notice-warning">{{ __('farmer.calculator.no_prices') }}</div>
            @endforelse
        </div>

        @if ($offers->isNotEmpty() && ! $calculated)
            <button class="primary-button w-full" form="buyer-calculator" type="submit">{{ __('farmer.calculator.calculate') }}</button>
        @elseif ($calculated)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-surface-container-low p-4 dark:bg-white/[0.03]">
                <p class="text-sm text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.calculator.calculated_snapshot') }}</p>
                <a class="secondary-button" href="{{ $adjustUrl }}">{{ __('farmer.calculator.adjust') }}</a>
            </div>
        @endif

        @if ($calculated && ! $bestOffer)
            <div class="notice-warning">{{ __('farmer.calculator.needs_sources') }}</div>
        @endif

        <div class="notice-error text-sm"><x-icon name="info" class="h-5 w-5 shrink-0" /><span>{{ __('farmer.calculator.disclaimer') }}</span></div>
    </section>
@endsection
