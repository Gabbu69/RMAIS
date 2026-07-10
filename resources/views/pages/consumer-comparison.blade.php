@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Consumer Comparison</p>
            <h1 class="mt-1 text-2xl font-bold">Compare latest retail offers</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Offers are separated by store and variety so a municipal average is not mistaken for a specific seller's price.</p>
        </div>

        @if ($hasDemoData)
            <div class="notice-warning">These are seeded demonstration offers, not verified store quotations.</div>
        @endif

        <div class="grid gap-3">
            @forelse ($offers as $offer)
                <article class="section-card">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-secondary">{{ $offer['variety'] }}</p>
                            <h2 class="mt-1 font-semibold">{{ $offer['source'] }}</h2>
                            <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ $offer['barangay'] }} · {{ $offer['recorded_on']->format('M j, Y') }}</p>
                        </div>
                        @if ($loop->first)
                            <span class="chip chip-success">Lowest shown</span>
                        @endif
                    </div>
                    <p class="mt-4 text-2xl font-bold">₱{{ number_format($offer['price'], 2) }}<span class="text-sm font-semibold text-on-surface-variant dark:text-[#c7cdc3]">/kg</span></p>
                </article>
            @empty
                <div class="section-card text-center">
                    <h2 class="font-semibold">No retail offers available</h2>
                    <p class="mt-2 text-sm text-on-surface-variant dark:text-[#c7cdc3]">Published retailer records will appear after field verification.</p>
                </div>
            @endforelse
        </div>

        <p class="rounded-xl bg-error-container p-3 text-xs font-medium text-on-error-container">{{ $disclaimer }}</p>
    </section>
@endsection
