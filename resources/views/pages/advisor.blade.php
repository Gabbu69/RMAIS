@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Smart Recommendation</p>
            <h1 class="mt-1 text-2xl font-bold">Explainable market guidance</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Choose an item to see a rule-based recommendation, the signal behind it, and the limits of the result.</p>
        </div>

        <form class="section-card" method="GET" action="{{ route('advisor') }}">
            <label class="block">
                <span class="text-sm font-semibold">Rice or palay item</span>
                <select class="form-control mt-2" name="variety" onchange="this.form.submit()">
                    @forelse ($prices as $price)
                        <option value="{{ $price['variety_id'] }}" @selected($selectedPrice && $selectedPrice['variety_id'] === $price['variety_id'])>
                            {{ $price['name'] }} — ₱{{ number_format($price['price'], 2) }}/kg
                        </option>
                    @empty
                        <option value="">No published data</option>
                    @endforelse
                </select>
            </label>
            <noscript><button class="secondary-button mt-3 w-full" type="submit">Show advice</button></noscript>
        </form>

        <section class="rounded-3xl bg-primary p-5 text-on-primary dark:bg-[#91d78a] dark:text-[#05220a]">
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm font-semibold">Current action</p>
                <span class="rounded-full border border-current/20 px-3 py-1 text-xs font-semibold">{{ $advice['confidence'] }} confidence</span>
            </div>
            <h2 class="mt-3 text-3xl font-bold">{{ $advice['action'] }}</h2>
            <p class="mt-3 text-sm leading-6 opacity-90">{{ $advice['reason'] }}</p>
        </section>

        @if ($selectedPrice)
            @include('partials.price-card', ['price' => $selectedPrice])
        @endif

        <div class="grid gap-3">
            <div class="section-card">
                <h2 class="text-lg font-semibold">For farmers</h2>
                <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">{{ $advice['farmer_message'] }}</p>
            </div>
            <div class="section-card">
                <h2 class="text-lg font-semibold">For buyers and households</h2>
                <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">{{ $advice['buyer_message'] }}</p>
            </div>
        </div>

        <section class="soft-card">
            <h2 class="text-sm font-semibold">Method used</h2>
            <p class="mt-2 text-xs leading-5 text-on-surface-variant dark:text-[#c7cdc3]">{{ $advice['methodology'] }} This is an explainable baseline, not a machine-learning forecast.</p>
        </section>

        <p class="rounded-xl bg-error-container p-3 text-xs font-medium text-on-error-container">{{ $disclaimer }}</p>
    </section>
@endsection
