@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Admin Dashboard</p>
            <h1 class="mt-1 text-2xl font-bold">Price collection workspace</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Encode field observations, protect their source trail, and publish only records ready for the public board.</p>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="metric-card">
                <p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Published</p>
                <p class="mt-2 text-2xl font-bold">{{ number_format($metrics['published_prices']) }}</p>
            </div>
            <div class="metric-card">
                <p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Drafts</p>
                <p class="mt-2 text-2xl font-bold">{{ number_format($metrics['draft_prices']) }}</p>
            </div>
            <div class="metric-card">
                <p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Active sources</p>
                <p class="mt-2 text-2xl font-bold">{{ number_format($metrics['sources']) }}</p>
            </div>
            <div class="metric-card">
                <p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Rice items</p>
                <p class="mt-2 text-2xl font-bold">{{ number_format($metrics['varieties']) }}</p>
            </div>
        </div>

        <div class="grid gap-3">
            <a class="primary-button w-full" href="{{ route('admin.price-records.create') }}">Add field price</a>
            <a class="secondary-button w-full" href="{{ route('admin.price-records.index') }}">Review price history</a>
        </div>

        <section class="section-card">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">Reference data</h2>
                <span class="chip">Admin</span>
            </div>
            <div class="mt-4 grid gap-2">
                <a class="secondary-button w-full" href="{{ route('admin.sources.index') }}">Manage market sources</a>
                <a class="secondary-button w-full" href="{{ route('admin.varieties.index') }}">Manage rice varieties</a>
                <a class="secondary-button w-full" href="{{ route('admin.reports.index') }}">Open reports and CSV export</a>
            </div>
        </section>

        <section class="section-card">
            <h2 class="text-lg font-semibold">Data quality attention</h2>
            <div class="mt-3 space-y-3">
                @forelse ($lowConfidencePrices as $price)
                    <div class="soft-card flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold">{{ $price['name'] }}</p>
                            <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ $price['source_count'] }} source(s) · {{ $price['recorded_on']->format('M j') }}</p>
                        </div>
                        <span class="chip {{ $price['confidence'] === 'Low' ? 'chip-error' : 'chip-warning' }}">{{ $price['confidence'] }}</span>
                    </div>
                @empty
                    <p class="text-sm text-on-surface-variant dark:text-[#c7cdc3]">All current signals have sufficient recent source coverage.</p>
                @endforelse
            </div>
        </section>
    </section>
@endsection
