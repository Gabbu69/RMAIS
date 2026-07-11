@extends('layouts.app')

@section('content')
    <div class="space-y-7">
        <section class="page-hero min-h-0 lg:flex lg:items-end lg:justify-between lg:gap-8">
            <div class="relative z-10 max-w-3xl">
                <p class="page-kicker"><x-icon name="records" class="h-4 w-4" /> Data administration</p>
                <h1 class="hero-title text-3xl sm:text-4xl">Price collection workspace</h1>
                <p class="hero-copy">Encode field observations, protect their source trail, and publish only records ready for the public market board.</p>
            </div>
            <a class="primary-button relative z-10 mt-6 !bg-secondary !text-[#2e2200] lg:mt-0" href="{{ route('admin.price-records.create') }}">
                <x-icon name="records" class="h-4 w-4" /> Add field price
            </a>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Collection metrics">
            <article class="metric-card">
                <span class="metric-icon"><x-icon name="prices" class="h-5 w-5" /></span>
                <p class="metric-label">Published</p>
                <p class="metric-value">{{ number_format($metrics['published_prices']) }}</p>
                <p class="metric-note">Visible observations</p>
            </article>
            <article class="metric-card">
                <span class="metric-icon"><x-icon name="records" class="h-5 w-5" /></span>
                <p class="metric-label">Drafts</p>
                <p class="metric-value">{{ number_format($metrics['draft_prices']) }}</p>
                <p class="metric-note">Awaiting review or publication</p>
            </article>
            <article class="metric-card">
                <span class="metric-icon"><x-icon name="sources" class="h-5 w-5" /></span>
                <p class="metric-label">Active sources</p>
                <p class="metric-value">{{ number_format($metrics['sources']) }}</p>
                <p class="metric-note">Current evidence providers</p>
            </article>
            <article class="metric-card">
                <span class="metric-icon"><x-icon name="sprout" class="h-5 w-5" /></span>
                <p class="metric-label">Rice items</p>
                <p class="metric-value">{{ number_format($metrics['varieties']) }}</p>
                <p class="metric-note">Tracked rice and palay</p>
            </article>
        </section>

        <section class="grid gap-5 lg:grid-cols-[0.95fr_1.05fr]">
            <article class="section-card">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="page-kicker">Reference data</p>
                        <h2 class="mt-2 text-xl font-extrabold">Collection tools</h2>
                    </div>
                    <span class="chip">Admin</span>
                </div>
                <div class="mt-5 grid gap-3">
                    <a class="action-tile action-tile-primary group" href="{{ route('admin.price-records.index') }}">
                        <span class="action-tile-icon"><x-icon name="database" class="h-5 w-5" /></span>
                        <span><strong>Review price history</strong><small>Inspect status, sources, and revisions</small></span>
                    </a>
                    <a class="action-tile group" href="{{ route('admin.sources.index') }}">
                        <span class="action-tile-icon"><x-icon name="sources" class="h-5 w-5" /></span>
                        <span><strong>Manage market sources</strong><small>Maintain traceable evidence providers</small></span>
                    </a>
                    <a class="action-tile group" href="{{ route('admin.varieties.index') }}">
                        <span class="action-tile-icon"><x-icon name="sprout" class="h-5 w-5" /></span>
                        <span><strong>Manage rice varieties</strong><small>Organize tracked items and categories</small></span>
                    </a>
                    <a class="action-tile group" href="{{ route('admin.reports.index') }}">
                        <span class="action-tile-icon"><x-icon name="reports" class="h-5 w-5" /></span>
                        <span><strong>Reports and CSV export</strong><small>Review trends and prepare evidence</small></span>
                    </a>
                </div>
            </article>

            <article class="section-card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="page-kicker">Quality review</p>
                        <h2 class="mt-2 text-xl font-extrabold">Data needing attention</h2>
                    </div>
                    <span class="trust-pill"><x-icon name="shield" class="h-4 w-4 text-primary" /> Coverage check</span>
                </div>

                <div class="mt-5 space-y-3">
                    @forelse ($lowConfidencePrices as $price)
                        <div class="soft-card flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-surface-container text-primary dark:bg-white/[0.06]">
                                    <x-icon name="trend" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-extrabold">{{ $price['name'] }}</p>
                                    <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ $price['source_count'] }} source(s) · {{ $price['recorded_on']->format('M j') }}</p>
                                </div>
                            </div>
                            <span class="chip {{ $price['confidence'] === 'Low' ? 'chip-error' : 'chip-warning' }}">{{ $price['confidence'] }}</span>
                        </div>
                    @empty
                        <div class="rounded-3xl bg-[#eef7ef] p-6 text-center dark:bg-primary/10">
                            <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-primary text-white"><x-icon name="shield" class="h-6 w-6" /></span>
                            <p class="mt-4 font-extrabold">Coverage looks healthy</p>
                            <p class="mt-2 text-sm text-on-surface-variant dark:text-[#c7cdc3]">All current signals have sufficient recent source coverage.</p>
                        </div>
                    @endforelse
                </div>
            </article>
        </section>
    </div>
@endsection
