@extends('layouts.app')

@section('content')
    <div class="space-y-8 lg:space-y-10">
        <section class="page-hero overflow-hidden">
            <div class="relative z-10 max-w-3xl">
                <p class="page-kicker">
                    <x-icon name="advisor" class="h-4 w-4" />
                    Explainable decision support
                </p>
                <h1 class="hero-title max-w-2xl">A clearer next step, grounded in the market evidence.</h1>
                <p class="hero-copy max-w-2xl">Select a rice or palay item to see a transparent, rule-based recommendation—along with the signal, confidence, and practical limits behind it.</p>
            </div>

            <div class="hero-stat relative z-10 mt-7 max-w-sm lg:absolute lg:bottom-8 lg:right-8 lg:mt-0">
                <span class="hero-stat-label">Current recommendation</span>
                <strong>{{ $advice['action'] }}</strong>
                <span>{{ $advice['confidence'] }} evidence confidence</span>
            </div>

            <div class="pointer-events-none absolute -bottom-24 -right-12 h-64 w-64 rounded-full bg-secondary/20 blur-3xl"></div>
        </section>

        <form class="filter-bar" method="GET" action="{{ route('advisor') }}">
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary dark:bg-primary/20">
                    <x-icon name="sprout" class="h-5 w-5" />
                </span>
                <label class="min-w-0 flex-1">
                    <span class="mb-1 block text-xs font-bold uppercase tracking-[0.12em] text-on-surface-variant">Market item</span>
                    <select class="form-control" name="variety" onchange="this.form.submit()">
                        @forelse ($prices as $price)
                            <option value="{{ $price['variety_id'] }}" @selected($selectedPrice && $selectedPrice['variety_id'] === $price['variety_id'])>
                                {{ $price['name'] }} — ₱{{ number_format($price['price'], 2) }}/kg
                            </option>
                        @empty
                            <option value="">No published data</option>
                        @endforelse
                    </select>
                </label>
            </div>
            <noscript><button class="secondary-button" type="submit">Show advice</button></noscript>
        </form>

        @if ($hasDemoData)
            <div class="notice-warning">
                <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0" />
                <div>
                    <strong class="block">Demonstration recommendation</strong>
                    <span>Replace demo observations with verified field data before acting on this result or citing it as a local market finding.</span>
                </div>
            </div>
        @endif

        <section class="grid gap-5 lg:grid-cols-[1.08fr_0.92fr]">
            <article class="relative overflow-hidden rounded-[2rem] bg-primary p-6 text-on-primary shadow-[0_24px_60px_rgba(20,83,45,0.2)] sm:p-8 dark:bg-[#8ddd8c] dark:text-[#05220a]">
                <div class="relative z-10">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="flex items-center gap-2 text-sm font-bold uppercase tracking-[0.14em] opacity-80">
                            <x-icon name="trend" class="h-4 w-4" />
                            Recommended action
                        </p>
                        <span class="rounded-full border border-current/20 bg-white/10 px-3 py-1.5 text-xs font-bold">{{ $advice['confidence'] }} evidence</span>
                    </div>

                    <h2 class="mt-8 max-w-md text-4xl font-extrabold leading-none tracking-[-0.05em] sm:text-5xl">{{ $advice['action'] }}</h2>
                    <p class="mt-5 max-w-xl text-sm leading-7 opacity-90 sm:text-base">{{ $advice['reason'] }}</p>

                    <div class="mt-8 flex items-center gap-3 border-t border-current/15 pt-5 text-xs font-semibold opacity-80">
                        <x-icon name="shield" class="h-4 w-4" />
                        Recommendation logic is visible and reviewable
                    </div>
                </div>
                <div class="pointer-events-none absolute -bottom-20 -right-14 h-64 w-64 rounded-full border-[32px] border-white/5"></div>
            </article>

            @if ($selectedPrice)
                @include('partials.price-card', ['price' => $selectedPrice])
            @else
                <article class="empty-state">
                    <x-icon name="database" class="mx-auto h-9 w-9 text-primary" />
                    <h2 class="mt-3 text-lg font-bold">No market item available</h2>
                    <p class="mt-2 text-sm text-on-surface-variant">Publish a verified observation to generate a recommendation.</p>
                </article>
            @endif
        </section>

        <section>
            <div class="mb-4">
                <p class="page-kicker">Practical interpretation</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">What this means for each audience</h2>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <article class="section-card group">
                    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-primary/10 text-primary transition-transform group-hover:-rotate-3 group-hover:scale-105 dark:bg-primary/20">
                        <x-icon name="sprout" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-5 text-lg font-extrabold">For farmers</h3>
                    <p class="mt-2 text-sm leading-7 text-on-surface-variant dark:text-[#c7cdc3]">{{ $advice['farmer_message'] }}</p>
                </article>

                <article class="section-card group">
                    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-secondary/15 text-[#886300] transition-transform group-hover:rotate-3 group-hover:scale-105 dark:text-secondary">
                        <x-icon name="prices" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-5 text-lg font-extrabold">For buyers and households</h3>
                    <p class="mt-2 text-sm leading-7 text-on-surface-variant dark:text-[#c7cdc3]">{{ $advice['buyer_message'] }}</p>
                </article>
            </div>
        </section>

        <section class="section-card lg:flex lg:items-center lg:justify-between lg:gap-10">
            <div class="flex items-start gap-4">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-surface-container text-primary dark:bg-[#26332a]">
                    <x-icon name="sources" class="h-6 w-6" />
                </span>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-on-surface-variant">Method used</p>
                    <h2 class="mt-1 text-lg font-extrabold">Transparent baseline, not a black box</h2>
                    <p class="mt-2 max-w-3xl text-sm leading-7 text-on-surface-variant dark:text-[#c7cdc3]">{{ $advice['methodology'] }} This is an explainable baseline, not a machine-learning forecast.</p>
                </div>
            </div>
            <span class="trust-pill mt-5 shrink-0 lg:mt-0">
                <x-icon name="shield" class="h-4 w-4" />
                Thesis-ready method note
            </span>
        </section>

        <p class="notice-error text-sm">
            <x-icon name="info" class="h-5 w-5 shrink-0" />
            <span><strong>Decision-support disclaimer:</strong> {{ $disclaimer }}</span>
        </p>
    </div>
@endsection
