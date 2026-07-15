@extends('layouts.app')

@section('content')
    <section class="space-y-5">
        <div>
            <p class="text-sm font-semibold text-secondary">{{ __('farmer.dashboard.kicker') }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ __('farmer.dashboard.title') }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.dashboard.intro') }}</p>
        </div>

        @if ($selectedPrice)
            <section class="rounded-3xl bg-primary p-5 text-on-primary shadow-xl shadow-primary/10 dark:bg-[#91d78a] dark:text-[#05220a]">
                <p class="text-xs font-bold uppercase tracking-[0.12em] opacity-75">{{ __('farmer.dashboard.current_price') }}</p>
                <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-lg font-bold">{{ $selectedPrice['name'] }}</p>
                        <p class="mt-1 text-4xl font-extrabold tracking-tight"><span class="text-xl align-top">&#8369;</span>{{ number_format($selectedPrice['price'], 2) }}<span class="ml-1 text-sm">/kg</span></p>
                    </div>
                    <div class="rounded-2xl bg-white/10 px-3 py-2 text-right text-xs font-semibold">
                        <p>{{ __('farmer.dashboard.updated', ['date' => $selectedPrice['recorded_on']->format('M j, Y')]) }}</p>
                        <p class="mt-1">{{ $selectedPrice['source_count'] }} verified source{{ $selectedPrice['source_count'] === 1 ? '' : 's' }}</p>
                    </div>
                </div>
            </section>

            <section class="section-card border-l-4 !border-l-secondary-container">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-secondary">{{ __('farmer.dashboard.guidance') }}</p>
                <h2 class="mt-2 text-2xl font-bold">{{ $advice['action'] }}</h2>
                <p class="mt-2 text-sm leading-6">{{ $advice['farmer_message'] }}</p>
                <details class="mt-4 border-t border-outline-variant/70 pt-4 dark:border-white/10">
                    <summary class="cursor-pointer text-sm font-bold text-primary dark:text-[#91d78a]">{{ __('farmer.dashboard.why') }}</summary>
                    <p class="mt-3 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">{{ $advice['reason'] }}</p>
                </details>
            </section>
        @else
            <div class="notice-warning">{{ __('farmer.dashboard.no_price') }}</div>
        @endif

        <div class="grid gap-3 sm:grid-cols-2">
            <a class="action-tile action-tile-primary group" href="{{ route('sell-calculator', ['rice_variety_id' => $selectedPrice['variety_id'] ?? null]) }}">
                <span class="action-tile-icon"><x-icon name="prices" class="h-5 w-5" /></span>
                <span><strong>{{ __('farmer.dashboard.compare') }}</strong><small>Sale value minus transport and buyer deductions</small></span>
            </a>
            <a class="action-tile group" href="{{ route('planting-planner') }}">
                <span class="action-tile-icon"><x-icon name="planner" class="h-5 w-5" /></span>
                <span><strong>{{ __('farmer.dashboard.planner') }}</strong><small>Save an estimated harvest window</small></span>
            </a>
            <a class="action-tile group" href="{{ route('farmer.outcomes.index') }}">
                <span class="action-tile-icon"><x-icon name="records" class="h-5 w-5" /></span>
                <span><strong>{{ __('farmer.dashboard.record_sale') }}</strong><small>Keep your actual take-home sale history</small></span>
            </a>
            <a class="action-tile group" href="{{ route('prices', ['category' => 'palay']) }}">
                <span class="action-tile-icon"><x-icon name="sources" class="h-5 w-5" /></span>
                <span><strong>{{ __('farmer.dashboard.details') }}</strong><small>See dates, buyers, and evidence</small></span>
            </a>
        </div>

        <p class="notice-error text-xs font-medium">{{ $disclaimer }}</p>
    </section>
@endsection
