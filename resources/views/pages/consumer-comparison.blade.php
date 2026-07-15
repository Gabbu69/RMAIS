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

        @forelse ($offers->groupBy('variety') as $variety => $varietyOffers)
            <section aria-labelledby="variety-{{ $loop->index }}">
                <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-secondary">Same-item comparison</p>
                        <h2 id="variety-{{ $loop->index }}" class="mt-1 text-lg font-bold">{{ $variety }}</h2>
                    </div>
                    <span class="chip">{{ $varietyOffers->count() }} store{{ $varietyOffers->count() === 1 ? '' : 's' }}</span>
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($varietyOffers->sortBy('price') as $offer)
                        <article class="section-card">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-semibold">{{ $offer['source'] }}</h3>
                                    <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ $offer['barangay'] }} · {{ $offer['recorded_on']->format('M j, Y') }}</p>
                                </div>
                                @if ($loop->first && $varietyOffers->count() > 1)
                                    <span class="chip chip-success">Lowest for this item</span>
                                @endif
                            </div>
                            <p class="mt-4 text-2xl font-bold">₱{{ number_format($offer['price'], 2) }}<span class="text-sm font-semibold text-on-surface-variant dark:text-[#c7cdc3]">/kg</span></p>
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="section-card text-center">
                <h2 class="font-semibold">No retail offers available</h2>
                <p class="mt-2 text-sm text-on-surface-variant dark:text-[#c7cdc3]">Published retailer records will appear after field verification.</p>
            </div>
        @endforelse

        <p class="rounded-xl bg-error-container p-3 text-xs font-medium text-on-error-container">{{ $disclaimer }}</p>
    </section>
@endsection
