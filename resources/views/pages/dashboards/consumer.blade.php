@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Consumer Dashboard</p>
            <h1 class="mt-1 text-2xl font-bold">Household rice watchlist</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Track recent retail rice averages and compare available store-level observations.</p>
        </div>

        <div class="grid gap-3">
            @forelse ($prices->take(3) as $price)
                @include('partials.price-card', ['price' => $price])
            @empty
                <div class="section-card text-center text-sm text-on-surface-variant dark:text-[#c7cdc3]">No published retail rice prices yet.</div>
            @endforelse
        </div>

        <a class="primary-button w-full" href="{{ route('consumer-comparison') }}">Compare retailer offers</a>
    </section>
@endsection
