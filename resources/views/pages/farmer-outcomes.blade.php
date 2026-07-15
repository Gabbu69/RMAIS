@extends('layouts.app')

@section('content')
    <section class="space-y-6">
        <div>
            <p class="text-sm font-semibold text-secondary">Thesis outcome diary</p>
            <h1 class="mt-1 text-2xl font-bold">{{ __('farmer.outcomes.heading') }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">{{ __('farmer.outcomes.intro') }}</p>
        </div>

        <div class="notice-warning text-sm">
            <div class="flex items-start gap-3">
                <x-icon name="shield" class="mt-0.5 h-5 w-5 shrink-0" />
                <div>
                    <p class="font-bold">Research data notice</p>
                    <p class="mt-1 leading-6">This diary stores sale and sale-cost details in your account for outcome evaluation. Do not place buyer phone numbers or other personal identifiers in Notes. Before field deployment, use the adviser- and ethics-approved consent, retention, correction, and withdrawal process.</p>
                </div>
            </div>
        </div>

        <form class="section-card space-y-4" method="POST" action="{{ route('farmer.outcomes.store') }}">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-bold">Palay type</span>
                    <select class="form-control mt-2" name="rice_variety_id" required>
                        @foreach ($varieties as $variety)
                            <option value="{{ $variety->id }}" @selected(old('rice_variety_id', request('rice_variety_id')) == $variety->id)>{{ $variety->name }}</option>
                        @endforeach
                    </select>
                    @error('rice_variety_id')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-bold">Buyer</span>
                    <select class="form-control mt-2" name="market_source_id">
                        <option value="">Buyer not listed</option>
                        @foreach ($sources as $source)
                            <option value="{{ $source->id }}" @selected(old('market_source_id', request('market_source_id')) == $source->id)>{{ $source->name }} &mdash; {{ $source->barangay }}</option>
                        @endforeach
                    </select>
                    @error('market_source_id')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-bold">Sale date</span>
                    <input class="form-control mt-2" type="date" name="sold_on" max="{{ now()->toDateString() }}" value="{{ old('sold_on', now()->toDateString()) }}" required>
                    @error('sold_on')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-bold">Weight sold (kg)</span>
                    <input class="form-control mt-2" type="number" name="weight_kg" min="1" max="100000" step="0.01" inputmode="decimal" value="{{ old('weight_kg', request('weight_kg')) }}" required>
                    @error('weight_kg')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-bold">Actual price per kg</span>
                    <input class="form-control mt-2" type="number" name="price_per_kg" min="1" max="500" step="0.01" inputmode="decimal" value="{{ old('price_per_kg', request('price_per_kg')) }}" required>
                    @error('price_per_kg')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-bold">Transport cost</span>
                    <input class="form-control mt-2" type="number" name="transport_cost" min="0" max="1000000" step="0.01" inputmode="decimal" value="{{ old('transport_cost', request('transport_cost', 0)) }}">
                    @error('transport_cost')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-bold">Other deductions</span>
                    <input class="form-control mt-2" type="number" name="other_deductions" min="0" max="1000000" step="0.01" inputmode="decimal" value="{{ old('other_deductions', request('other_deductions', 0)) }}">
                    @error('other_deductions')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-bold">Recommendation you saw (optional)</span>
                    <select class="form-control mt-2" name="advice_action">
                        <option value="">I did not record it</option>
                        @foreach ($adviceActions as $action)
                            <option value="{{ $action }}" @selected(old('advice_action') === $action)>{{ $action }}</option>
                        @endforeach
                    </select>
                    <span class="mt-1 block text-xs leading-5 text-on-surface-variant">Choose the recommendation shown when you made the decision. RMAIS will not substitute today’s advice for a past sale.</span>
                    @error('advice_action')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-bold">Did you follow the RMAIS advice?</span>
                    <select class="form-control mt-2" name="followed_advice">
                        <option value="unsure">Unsure / not applicable</option>
                        <option value="1" @selected(old('followed_advice') === '1')>Yes</option>
                        <option value="0" @selected(old('followed_advice') === '0')>No</option>
                    </select>
                    @error('followed_advice')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
            </div>
            <label class="block">
                <span class="text-sm font-bold">Notes (optional)</span>
                <textarea class="form-control mt-2" name="notes" maxlength="1000" placeholder="Quality, moisture, weighing, or buyer deductions">{{ old('notes') }}</textarea>
                @error('notes')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
            </label>
            <button class="primary-button w-full" type="submit">Save actual sale and calculate take-home amount</button>
        </form>

        <section>
            <div class="mb-3 flex items-end justify-between gap-3">
                <div><p class="text-xs font-bold uppercase tracking-[0.12em] text-secondary">Your evidence</p><h2 class="mt-1 text-xl font-bold">Recorded sales</h2></div>
                <span class="chip">Total after recorded sale costs: {{ $totalNetIncome < 0 ? '-' : '' }}&#8369;{{ number_format(abs($totalNetIncome), 2) }}</span>
            </div>
            <div class="space-y-3">
                @forelse ($outcomes as $outcome)
                    <article class="section-card">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div><h3 class="font-bold">{{ $outcome->variety?->name }}</h3><p class="mt-1 text-xs text-on-surface-variant">{{ $outcome->source?->name ?? 'Unlisted buyer' }} &middot; {{ $outcome->sold_on->format('M j, Y') }}</p></div>
                            <p class="text-xl font-extrabold {{ (float) $outcome->net_income < 0 ? 'text-error' : 'text-primary dark:text-[#91d78a]' }}">{{ (float) $outcome->net_income < 0 ? '-' : '' }}&#8369;{{ number_format(abs((float) $outcome->net_income), 2) }} after sale costs</p>
                        </div>
                        <div class="mt-3 grid grid-cols-3 gap-2 text-xs">
                            <div class="data-point"><p class="data-point-label">Weight</p><p class="data-point-value">{{ number_format((float) $outcome->weight_kg, 2) }} kg</p></div>
                            <div class="data-point"><p class="data-point-label">Actual price</p><p class="data-point-value">&#8369;{{ number_format((float) $outcome->price_per_kg, 2) }}</p></div>
                            <div class="data-point"><p class="data-point-label">Advice reported</p><p class="data-point-value">{{ $outcome->advice_action ?? 'Not recorded' }}</p></div>
                        </div>
                    </article>
                @empty
                    <div class="notice-warning">No actual sales have been recorded yet.</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $outcomes->links() }}</div>
        </section>
    </section>
@endsection
