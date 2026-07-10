@extends('layouts.app')

@section('content')
    <section class="flex min-h-[70vh] flex-col justify-between gap-6">
        <div class="space-y-5">
            <span class="chip">Mobile-first thesis application</span>
            <div>
                <h1 class="text-3xl font-bold leading-tight">Welcome to RMAIS for M'lang rice prices.</h1>
                <p class="mt-3 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">A local system for checking source-backed rice and palay prices, reading explainable recommendations, and planning estimated harvest windows.</p>
            </div>
            <div class="grid gap-3">
                <div class="soft-card">
                    <h2 class="font-semibold">Rice and palay only</h2>
                    <p class="mt-1 text-sm text-on-surface-variant dark:text-[#c7cdc3]">Administrators configure the locally monitored palay types and milled rice varieties.</p>
                </div>
                <div class="soft-card">
                    <h2 class="font-semibold">Local to M'lang</h2>
                    <p class="mt-1 text-sm text-on-surface-variant dark:text-[#c7cdc3]">Designed around local source checks and barangay-level price reporting in North Cotabato.</p>
                </div>
                <div class="soft-card">
                    <h2 class="font-semibold">Low-end phone friendly</h2>
                    <p class="mt-1 text-sm text-on-surface-variant dark:text-[#c7cdc3]">Readable cards, large controls, minimal motion, dark mode, and an installable app shell.</p>
                </div>
                <div class="soft-card">
                    <h2 class="font-semibold">Transparent guidance</h2>
                    <p class="mt-1 text-sm text-on-surface-variant dark:text-[#c7cdc3]">Every recommendation shows the price movement, source confidence, method, and decision-support disclaimer.</p>
                </div>
            </div>
        </div>
        <a class="primary-button w-full" href="{{ route('home') }}">Continue</a>
    </section>
@endsection
