@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Farmer Dashboard</p>
            <h1 class="mt-1 text-2xl font-bold">Today's palay signals</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Review the latest source-based price movement before deciding when and where to sell.</p>
        </div>

        <section class="rounded-3xl bg-primary p-5 text-on-primary dark:bg-[#91d78a] dark:text-[#05220a]">
            <p class="text-sm font-semibold">Current guidance</p>
            <h2 class="mt-2 text-2xl font-bold">{{ $advice['action'] }}</h2>
            <p class="mt-2 text-sm leading-6 opacity-90">{{ $advice['farmer_message'] }}</p>
        </section>

        @if ($selectedPrice)
            @include('partials.price-card', ['price' => $selectedPrice])
        @else
            <div class="section-card text-center text-sm text-on-surface-variant dark:text-[#c7cdc3]">No published palay prices yet.</div>
        @endif

        <div class="grid grid-cols-2 gap-3">
            <a class="metric-card" href="{{ route('prices', ['category' => 'palay']) }}">
                <p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Palay items</p>
                <p class="mt-2 text-xl font-bold">{{ $prices->count() }}</p>
                <p class="mt-1 text-xs font-semibold text-primary dark:text-[#91d78a]">Open price board</p>
            </a>
            <a class="metric-card" href="{{ route('planting-planner') }}">
                <p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Planning tool</p>
                <p class="mt-2 text-base font-bold">Harvest window</p>
                <p class="mt-1 text-xs font-semibold text-primary dark:text-[#91d78a]">Calculate now</p>
            </a>
        </div>

        <p class="rounded-xl bg-error-container p-3 text-xs font-medium text-on-error-container">{{ $disclaimer }}</p>
    </section>
@endsection
