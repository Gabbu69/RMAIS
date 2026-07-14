@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Planting Planner</p>
            <h1 class="mt-1 text-2xl font-bold">Estimate a harvest window</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">The estimate uses the selected variety's typical maturity duration and shows a practical ±7-day field window.</p>
        </div>

        @if ($varieties->isEmpty())
            <div class="notice-warning">No active palay varieties with maturity days are configured. Ask an administrator to complete the rice-item reference data.</div>
        @endif

        <form class="section-card space-y-4" method="GET" action="{{ route('planting-planner') }}">
            <label class="block">
                <span class="text-sm font-semibold">Palay variety or type</span>
                <select class="form-control mt-2" name="rice_variety_id" required>
                    @foreach ($varieties as $variety)
                        <option value="{{ $variety->id }}" @selected($selectedVariety?->id === $variety->id)>
                            {{ $variety->name }} ({{ $variety->maturity_days }} days)
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="text-sm font-semibold">Planting date</span>
                <input class="form-control mt-2" name="planting_date" type="date" value="{{ $plantingDate->toDateString() }}" required>
            </label>
            <button class="primary-button w-full disabled:cursor-not-allowed disabled:opacity-50" type="submit" @disabled($varieties->isEmpty())>Calculate harvest window</button>
        </form>

        @if ($result)
            <section class="rounded-3xl bg-primary p-5 text-on-primary dark:bg-[#91d78a] dark:text-[#05220a]">
                <p class="text-sm font-semibold">Estimated harvest window</p>
                <h2 class="mt-3 text-2xl font-bold">{{ $result['window_start']->format('M j') }} – {{ $result['window_end']->format('M j, Y') }}</h2>
                <p class="mt-3 text-sm leading-6 opacity-90">Center estimate: {{ $result['estimated_harvest']->format('F j, Y') }}, based on {{ $result['maturity_days'] }} days after planting.</p>
            </section>

            @auth
                @if (auth()->user()->hasRole('farmer'))
                    <form class="section-card space-y-4" method="POST" action="{{ route('planting-planner.store') }}">
                        @csrf
                        <input type="hidden" name="rice_variety_id" value="{{ $selectedVariety->id }}">
                        <input type="hidden" name="planting_date" value="{{ $plantingDate->toDateString() }}">
                        <div>
                            <h2 class="text-lg font-semibold">Save this planting plan</h2>
                            <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">Keep the dates on your farmer account so you can check the harvest window later.</p>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="block">
                                <span class="text-sm font-semibold">Farm or field name</span>
                                <input class="form-control mt-2" type="text" name="farm_name" maxlength="100" value="{{ old('farm_name') }}" placeholder="Example: North field" required>
                            </label>
                            <label class="block">
                                <span class="text-sm font-semibold">Barangay (optional)</span>
                                <input class="form-control mt-2" type="text" name="barangay" maxlength="100" value="{{ old('barangay') }}">
                            </label>
                        </div>
                        <label class="block">
                            <span class="text-sm font-semibold">Notes (optional)</span>
                            <textarea class="form-control mt-2" name="notes" maxlength="1000" placeholder="Seed label, irrigation, or field condition">{{ old('notes') }}</textarea>
                        </label>
                        <button class="secondary-button w-full" type="submit">Save plan</button>
                    </form>
                @endif
            @endauth
        @endif

        @if ($priceContext)
            <section class="section-card">
                <h2 class="text-lg font-semibold">Current market context</h2>
                <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">The latest {{ $selectedVariety->name }} signal is {{ strtolower($priceContext['trend']) }} at ₱{{ number_format($priceContext['price'], 2) }}/kg. This current signal is shown for context and is not a harvest-date price prediction.</p>
            </section>
        @endif

        <div class="notice-warning">Actual harvest depends on seed class, weather, irrigation, pest pressure, and field conditions. Confirm the maturity range with the seed label or an agriculture technician.</div>

        @if ($savedPlantings->isNotEmpty())
            <section>
                <h2 class="text-lg font-semibold">My saved planting plans</h2>
                <div class="mt-3 space-y-3">
                    @foreach ($savedPlantings as $planting)
                        <article class="section-card">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-bold">{{ $planting->farm_name }}</h3>
                                    <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ $planting->variety?->name }}{{ $planting->barangay ? ' · '.$planting->barangay : '' }}</p>
                                </div>
                                <span class="chip">Planted {{ $planting->planting_date->format('M j, Y') }}</span>
                            </div>
                            <p class="mt-4 text-sm">Estimated harvest: <strong>{{ $planting->window_start->format('M j') }} &ndash; {{ $planting->window_end->format('M j, Y') }}</strong></p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </section>
@endsection
