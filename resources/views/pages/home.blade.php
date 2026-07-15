@extends('layouts.app')

@section('content')
    @php($pulse = $prices->first())

    <section class="space-y-6 sm:space-y-8">
        <div class="page-hero !p-0">
            <div class="relative z-10 grid min-h-[440px] items-center lg:grid-cols-[1.08fr_.92fr]">
                <div class="p-6 sm:p-9 lg:p-11">
                    <p class="page-kicker"><x-icon name="sprout" class="h-4 w-4" />Rice intelligence for M'lang</p>
                    <h1 class="hero-title max-w-2xl">Better market decisions start with prices you can verify.</h1>
                    <p class="hero-copy max-w-xl">RMAIS turns local rice and palay observations into a traceable price board, clear market movement, and explainable guidance for farmers, buyers, and households.</p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a class="primary-button !bg-[#f3c35d] !text-[#2f2104] !shadow-black/10 hover:!bg-[#ffd77d]" href="{{ route('prices') }}"><x-icon name="prices" class="h-4 w-4" />Explore market prices</a>
                        <a class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-5 py-2.5 text-sm font-bold text-white transition hover:-translate-y-0.5 hover:bg-white/15" href="{{ route('onboarding') }}"><x-icon name="info" class="h-4 w-4" />How RMAIS works</a>
                    </div>
                    <div class="mt-8 flex flex-wrap gap-2">
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-2 text-xs font-bold text-white/80"><x-icon name="shield" class="h-4 w-4 text-[#f3c35d]" />Source-backed</span>
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-2 text-xs font-bold text-white/80"><x-icon name="trend" class="h-4 w-4 text-[#f3c35d]" />Explainable rules</span>
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-2 text-xs font-bold text-white/80"><x-icon name="location" class="h-4 w-4 text-[#f3c35d]" />Locally focused</span>
                    </div>
                </div>

                <div class="relative hidden h-full min-h-[440px] overflow-hidden lg:block">
                    <img class="absolute inset-0 h-full w-full object-cover object-center opacity-95" src="/rice-market-visual.svg" alt="Rice fields and market analytics illustration">
                    @if ($pulse)
                        <div class="absolute bottom-8 left-8 right-8 rounded-3xl border border-white/25 bg-white/90 p-5 text-on-surface shadow-2xl backdrop-blur-md dark:bg-[#102219]/90 dark:text-white">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-secondary">Featured market pulse</p>
                                    <p class="mt-1 text-lg font-extrabold">{{ $pulse['name'] }}</p>
                                </div>
                                <span class="coverage-badge"><span class="coverage-dot"></span>{{ $pulse['coverage'] }}</span>
                            </div>
                            <div class="mt-4 flex items-end justify-between gap-3">
                                <p class="text-3xl font-extrabold tracking-[-0.04em]">₱{{ number_format($pulse['price'], 2) }}<span class="text-xs text-on-surface-variant">/kg</span></p>
                                <span class="trend-pill {{ ($pulse['change_percent'] ?? 0) >= 0 ? 'trend-pill-up' : 'trend-pill-down' }}">{{ $pulse['change_percent'] === null ? 'New' : sprintf('%+.1f%%', $pulse['change_percent']) }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($hasDemoData)
            <div class="notice-warning">
                <div class="flex items-start gap-3"><x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0" /><div><p class="font-extrabold">You are viewing demonstration observations.</p><p class="mt-1 text-amber-900/75 dark:text-amber-100/75">They are intentionally labeled and should be replaced with verified M'lang field data before real use.</p></div></div>
            </div>
        @endif

        <div class="grid gap-5 xl:grid-cols-[1.45fr_.55fr]">
            <section>
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-secondary">Market snapshot</p>
                        <h2 class="mt-1 text-2xl font-extrabold tracking-[-0.03em]">Latest featured prices</h2>
                    </div>
                    <a class="link-button" href="{{ route('prices') }}">View complete board <span aria-hidden="true">→</span></a>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    @forelse ($prices as $price)
                        @include('partials.price-card', ['price' => $price])
                    @empty
                        <div class="section-card text-center md:col-span-2">
                            <h2 class="font-extrabold">No published prices yet</h2>
                            <p class="mt-2 text-sm text-on-surface-variant">An administrator must publish verified market observations before prices appear here.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <aside class="section-card relative overflow-hidden !bg-[#edf7ed] dark:!bg-[#193225]">
                <div class="absolute -right-12 -top-12 h-40 w-40 rounded-full bg-[#b9dfb7]/40 blur-2xl"></div>
                <div class="relative">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-primary text-white dark:bg-[#9bd39e] dark:text-[#123f2d]"><x-icon name="advisor" class="h-6 w-6" /></span>
                    <p class="mt-6 text-xs font-extrabold uppercase tracking-[0.14em] text-secondary">Current guidance</p>
                    <h2 class="mt-2 text-2xl font-extrabold tracking-[-0.03em]">{{ $advice['action'] }}</h2>
                    <p class="mt-3 text-sm leading-6 text-on-surface-variant dark:text-[#c2d0c6]">{{ $advice['reason'] }}</p>
                    <div class="mt-5 flex items-center justify-between rounded-2xl bg-white/70 p-3 dark:bg-white/[0.05]">
                        <span class="text-xs font-bold text-on-surface-variant">Evidence strength</span>
                        <span class="chip">{{ $advice['confidence'] }}</span>
                    </div>
                    <a class="primary-button mt-5 w-full" href="{{ route('advisor') }}">Open full explanation <span aria-hidden="true">→</span></a>
                    <p class="mt-4 text-[11px] leading-5 text-on-surface-variant">{{ $disclaimer }}</p>
                </div>
            </aside>
        </div>

        <section class="grid gap-4 md:grid-cols-3">
            <a class="metric-card group" href="{{ route('prices') }}"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-tertiary-container text-primary"><x-icon name="prices" /></span><h3 class="mt-4 font-extrabold">Compare market prices</h3><p class="mt-2 text-sm leading-6 text-on-surface-variant">Review current source averages and open each source breakdown.</p><span class="mt-4 inline-block text-sm font-bold text-primary group-hover:translate-x-1">Open price board →</span></a>
            <a class="metric-card group" href="{{ route('advisor') }}"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#fff0c9] text-secondary"><x-icon name="advisor" /></span><h3 class="mt-4 font-extrabold">Understand the signal</h3><p class="mt-2 text-sm leading-6 text-on-surface-variant">See why a recommendation appears and what evidence supports it.</p><span class="mt-4 inline-block text-sm font-bold text-primary group-hover:translate-x-1">Review guidance →</span></a>
            <a class="metric-card group" href="{{ auth()->check() ? route('dashboard') : route('register') }}"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#e8ecff] text-[#4655a5]"><x-icon name="users" /></span><h3 class="mt-4 font-extrabold">Use a role dashboard</h3><p class="mt-2 text-sm leading-6 text-on-surface-variant">Access tools tailored to farmers, traders, consumers, and encoders.</p><span class="mt-4 inline-block text-sm font-bold text-primary group-hover:translate-x-1">{{ auth()->check() ? 'Open dashboard' : 'Create account' }} →</span></a>
        </section>
    </section>
@endsection
