@extends('layouts.app')

@section('content')
    @php
        $palayCount = $prices->where('category', 'palay')->count();
        $riceCount = $prices->where('category', 'milled_rice')->count();
        $averageSources = $prices->isEmpty() ? 0 : round($prices->avg('source_count'), 1);
    @endphp

    <section class="space-y-6 sm:space-y-8">
        <div class="page-hero">
            <div class="relative z-10 grid items-center gap-8 lg:grid-cols-[1.05fr_.95fr]">
                <div>
                    <p class="page-kicker"><x-icon name="prices" class="h-4 w-4" />Public market board</p>
                    <h1 class="hero-title">Rice prices you can trace, compare, and explain.</h1>
                    <p class="hero-copy">A current view of published palay and milled-rice observations across M'lang, with source coverage and trend evidence shown beside every price.</p>

                    <div class="mt-7 grid grid-cols-3 gap-2.5 sm:max-w-xl sm:gap-3">
                        <div class="hero-stat">
                            <p class="hero-stat-label">Tracked items</p>
                            <p class="hero-stat-value">{{ $prices->count() }}</p>
                        </div>
                        <div class="hero-stat">
                            <p class="hero-stat-label">Avg. sources</p>
                            <p class="hero-stat-value">{{ $averageSources }}</p>
                        </div>
                        <div class="hero-stat">
                            <p class="hero-stat-label">Latest update</p>
                            <p class="hero-stat-value !text-base">{{ $latestUpdate?->format('M j') ?? 'Pending' }}</p>
                        </div>
                    </div>
                </div>

                <div class="relative hidden min-h-64 lg:block">
                    <img class="absolute inset-0 h-full w-full object-contain drop-shadow-2xl" src="/rice-market-visual.svg" alt="Illustration of rice fields with a rising market chart">
                </div>
            </div>
        </div>

        @if ($hasDemoData)
            <div class="notice-warning">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-200/70 text-amber-900"><x-icon name="info" class="h-5 w-5" /></span>
                    <div>
                        <p class="font-extrabold">Demonstration dataset</p>
                        <p class="mt-1 leading-5 text-amber-900/75 dark:text-amber-100/75">These records show how RMAIS works. Replace them with verified field observations before citing results or making real market decisions.</p>
                    </div>
                </div>
            </div>
        @endif

        <form class="filter-bar flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between" method="GET" action="{{ route('prices') }}">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-secondary">Browse the board</p>
                <h2 class="mt-1 text-xl font-extrabold tracking-[-0.02em]">Choose a market category</h2>
                <p class="mt-1 text-sm text-on-surface-variant">{{ $palayCount }} palay items · {{ $riceCount }} milled-rice items</p>
            </div>
            <label class="block w-full sm:max-w-xs">
                <span class="mb-1.5 block text-xs font-bold text-on-surface-variant">Market category</span>
                <select class="form-control" name="category" onchange="this.form.submit()">
                    <option value="">All rice and palay</option>
                    <option value="palay" @selected($selectedCategory === 'palay')>Palay / farmgate</option>
                    <option value="milled_rice" @selected($selectedCategory === 'milled_rice')>Milled rice / retail</option>
                </select>
            </label>
            <noscript><button class="secondary-button" type="submit">Apply filter</button></noscript>
        </form>

        <div>
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-secondary">Latest observations</p>
                    <h2 class="mt-1 text-2xl font-extrabold tracking-[-0.03em]">{{ $selectedCategory === 'palay' ? 'Palay prices' : ($selectedCategory === 'milled_rice' ? 'Milled-rice prices' : 'Complete market board') }}</h2>
                </div>
                <span class="trust-pill"><x-icon name="shield" class="h-4 w-4 text-primary dark:text-[#9bd39e]" />Published, non-voided records only</span>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($prices as $price)
                    @include('partials.price-card', ['price' => $price])
                @empty
                    <div class="section-card text-center md:col-span-2 xl:col-span-3">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-surface-container-low text-primary"><x-icon name="database" class="h-6 w-6" /></span>
                        <h2 class="mt-4 text-lg font-extrabold">No matching published data</h2>
                        <p class="mt-2 text-sm text-on-surface-variant">Try another category or return after the next verified field collection.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <section class="section-card overflow-hidden !p-0">
            <div class="grid gap-0 lg:grid-cols-[.8fr_1.2fr]">
                <div class="bg-primary p-6 text-white sm:p-8 dark:bg-[#173e2d]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10"><x-icon name="shield" class="h-6 w-6" /></span>
                    <p class="mt-6 text-xs font-extrabold uppercase tracking-[0.15em] text-[#f3c35d]">Transparent methodology</p>
                    <h2 class="mt-2 text-2xl font-extrabold tracking-[-0.03em]">How every board value is built</h2>
                    <p class="mt-3 text-sm leading-6 text-white/70">RMAIS favors traceability over black-box claims. Each signal exposes its freshness, source coverage, and comparison evidence.</p>
                </div>
                <div class="grid gap-3 p-5 sm:grid-cols-2 sm:p-6">
                    <div class="method-step flex gap-3"><span class="method-number">1</span><div><p class="font-extrabold">Latest price</p><p class="mt-1 text-xs leading-5 text-on-surface-variant">Average of active sources on the newest published date.</p></div></div>
                    <div class="method-step flex gap-3"><span class="method-number">2</span><div><p class="font-extrabold">Seven-day movement</p><p class="mt-1 text-xs leading-5 text-on-surface-variant">Compared with equal-weight daily averages from the prior seven days.</p></div></div>
                    <div class="method-step flex gap-3"><span class="method-number">3</span><div><p class="font-extrabold">Evidence strength</p><p class="mt-1 text-xs leading-5 text-on-surface-variant">Uses freshness, comparison days, and sources present in both periods.</p></div></div>
                    <div class="method-step flex gap-3"><span class="method-number">4</span><div><p class="font-extrabold">Scope protection</p><p class="mt-1 text-xs leading-5 text-on-surface-variant">Demonstration and verified field data are never blended.</p></div></div>
                </div>
            </div>
        </section>
    </section>
@endsection
