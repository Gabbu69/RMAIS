@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Public Price Board</p>
            <h1 class="mt-1 text-2xl font-bold">Published rice prices</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">
                Each amount is the average of the most recent published observations for that item.
                @if ($latestUpdate)
                    Latest board update: {{ $latestUpdate->format('M j, Y') }}.
                @endif
            </p>
        </div>

        @if ($hasDemoData)
            <div class="notice-warning">Demo records are clearly marked and must not be presented as official M'lang market prices.</div>
        @endif

        <form class="section-card" method="GET" action="{{ route('prices') }}">
            <label class="block">
                <span class="text-sm font-semibold">Show category</span>
                <select class="form-control mt-2" name="category" onchange="this.form.submit()">
                    <option value="">All rice and palay</option>
                    <option value="palay" @selected($selectedCategory === 'palay')>Palay</option>
                    <option value="milled_rice" @selected($selectedCategory === 'milled_rice')>Milled rice</option>
                </select>
            </label>
            <noscript><button class="secondary-button mt-3 w-full" type="submit">Apply filter</button></noscript>
        </form>

        <div class="grid gap-3">
            @forelse ($prices as $price)
                @include('partials.price-card', ['price' => $price])
            @empty
                <div class="section-card text-center">
                    <h2 class="font-semibold">No matching published data</h2>
                    <p class="mt-2 text-sm text-on-surface-variant dark:text-[#c7cdc3]">Try another category or return after the next field collection.</p>
                </div>
            @endforelse
        </div>

        <section class="section-card">
            <h2 class="text-lg font-semibold">How the board is calculated</h2>
            <ul class="mt-3 space-y-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">
                <li><strong>Price:</strong> average of sources recorded on the latest available date.</li>
                <li><strong>7-day change:</strong> latest average compared with observations from the preceding seven days.</li>
                <li><strong>Confidence:</strong> based on number of sources and how recent the collection is.</li>
            </ul>
        </section>
    </section>
@endsection
