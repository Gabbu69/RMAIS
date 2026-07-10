@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div class="rounded-3xl bg-primary p-5 text-on-primary dark:bg-[#91d78a] dark:text-[#05220a]">
            <p class="text-sm font-semibold">Rice market intelligence for M'lang</p>
            <h1 class="mt-3 text-3xl font-bold leading-tight">Local prices that are traceable to their sources.</h1>
            <p class="mt-3 text-sm leading-6 opacity-90">Compare published rice and palay prices, understand recent movement, and review explainable decision support for farmers, buyers, and households.</p>
            <div class="mt-5 flex flex-wrap gap-2">
                <a class="primary-button bg-on-primary text-primary hover:bg-surface-container-high dark:bg-[#05220a] dark:text-white" href="{{ route('prices') }}">View price board</a>
                <a class="secondary-button border-white/40 bg-white/10 text-on-primary hover:bg-white/20 dark:text-[#05220a]" href="{{ route('onboarding') }}">How it works</a>
            </div>
        </div>

        @if ($hasDemoData)
            <div class="notice-warning">
                <p class="font-semibold">Demonstration data is displayed.</p>
                <p class="mt-1 leading-5">Replace seeded records with verified M'lang field observations before using RMAIS for real decisions.</p>
            </div>
        @endif

        <div class="grid gap-3">
            @forelse ($prices as $price)
                @include('partials.price-card', ['price' => $price])
            @empty
                <div class="section-card text-center">
                    <h2 class="font-semibold">No published prices yet</h2>
                    <p class="mt-2 text-sm text-on-surface-variant dark:text-[#c7cdc3]">An administrator must publish verified market observations before prices appear here.</p>
                </div>
            @endforelse
        </div>

        <section class="section-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-secondary">Current signal</p>
                    <h2 class="mt-1 text-xl font-semibold">Smart Recommendation</h2>
                </div>
                <span class="chip">{{ $advice['confidence'] }}</span>
            </div>
            <p class="mt-3 text-2xl font-bold">{{ $advice['action'] }}</p>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">{{ $advice['reason'] }}</p>
            <a class="secondary-button mt-4 w-full" href="{{ route('advisor') }}">See explanation</a>
            <p class="mt-4 rounded-xl bg-error-container p-3 text-xs font-medium text-on-error-container">{{ $disclaimer }}</p>
        </section>
    </section>
@endsection
