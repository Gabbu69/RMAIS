@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Rice Trader Dashboard</p>
            <h1 class="mt-1 text-2xl font-bold">Local palay buying signals</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Compare the municipal signal with your actual quality grade, transport cost, and agreed buying terms.</p>
        </div>

        <section class="section-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-secondary">Buyer guidance</p>
            <h2 class="mt-2 text-xl font-bold">{{ $advice['action'] }}</h2>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">{{ $advice['buyer_message'] }}</p>
        </section>

        <div class="grid gap-3">
            @forelse ($prices as $price)
                @include('partials.price-card', ['price' => $price])
            @empty
                <div class="section-card text-center text-sm text-on-surface-variant dark:text-[#c7cdc3]">No published palay prices yet.</div>
            @endforelse
        </div>

        <p class="rounded-xl bg-error-container p-3 text-xs font-medium text-on-error-container">{{ $disclaimer }}</p>
    </section>
@endsection
