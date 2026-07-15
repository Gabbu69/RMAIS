@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <a class="link-button" href="{{ route('admin.price-records.index') }}">← Back to price history</a>
            <p class="mt-4 text-sm font-semibold text-secondary">Administration</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $priceRecord->exists ? 'Edit price record' : 'Add field price' }}</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Use one record per source, rice item, and collection date. A different administrator must verify every submitted price before it appears publicly.</p>
        </div>

        <form class="space-y-4" method="POST" action="{{ $priceRecord->exists ? route('admin.price-records.update', $priceRecord) : route('admin.price-records.store') }}">
            @csrf
            @if ($priceRecord->exists)
                @method('PUT')
            @endif

            @if ($priceRecord->exists && $priceRecord->verification_status === 'approved')
                <div class="notice-warning text-sm">Saving any change removes this value from public calculations until a different administrator reviews and approves it again.</div>
            @endif

            <section class="section-card space-y-4">
                <h2 class="text-lg font-semibold">Observation details</h2>
                <label class="block">
                    <span class="text-sm font-semibold">Collection date</span>
                    <input class="form-control mt-2" type="date" name="recorded_on" max="{{ now()->toDateString() }}" value="{{ old('recorded_on', $priceRecord->recorded_on?->format('Y-m-d')) }}" required>
                    @error('recorded_on')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Market source</span>
                    <select class="form-control mt-2" name="market_source_id" required>
                        <option value="">Select a verified source</option>
                        @foreach ($sources as $source)
                            <option value="{{ $source->id }}" @selected(old('market_source_id', $priceRecord->market_source_id) == $source->id)>
                                {{ $source->name }} — {{ $source->barangay }}
                            </option>
                        @endforeach
                    </select>
                    @error('market_source_id')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Collection method</span>
                    <select class="form-control mt-2" name="collection_method" required>
                        @foreach ($methods as $value => $label)
                            <option value="{{ $value }}" @selected(old('collection_method', $priceRecord->collection_method) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('collection_method')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
            </section>

            <section class="section-card space-y-4 border-l-4 !border-l-secondary-container">
                <h2 class="text-lg font-semibold">Rice and price</h2>
                <label class="block">
                    <span class="text-sm font-semibold">Rice or palay item</span>
                    <select class="form-control mt-2" name="rice_variety_id" required>
                        <option value="">Select an item</option>
                        @foreach ($varieties as $variety)
                            <option value="{{ $variety->id }}" @selected(old('rice_variety_id', $priceRecord->rice_variety_id) == $variety->id)>
                                {{ $variety->name }} ({{ $variety->category === 'palay' ? 'Palay' : 'Milled Rice' }})
                            </option>
                        @endforeach
                    </select>
                    @error('rice_variety_id')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Price per kilogram</span>
                    <div class="relative mt-2">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 font-semibold text-on-surface-variant dark:text-[#c7cdc3]">₱</span>
                        <input class="form-control !pl-8" type="number" name="price_per_kg" min="1" max="500" step="0.01" inputmode="decimal" value="{{ old('price_per_kg', $priceRecord->price_per_kg) }}" required>
                    </div>
                    @error('price_per_kg')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
            </section>

            <section class="section-card space-y-4">
                <h2 class="text-lg font-semibold">Verification and publication</h2>
                <label class="block">
                    <span class="text-sm font-semibold">Reference number <span class="font-normal text-on-surface-variant dark:text-[#c7cdc3]">(required for official bulletins)</span></span>
                    <input class="form-control mt-2" type="text" name="reference_number" maxlength="100" value="{{ old('reference_number', $priceRecord->reference_number) }}" placeholder="Field sheet or bulletin reference">
                    @error('reference_number')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Notes <span class="font-normal text-on-surface-variant dark:text-[#c7cdc3]">(optional)</span></span>
                    <textarea class="form-control mt-2" name="notes" maxlength="1000" placeholder="Quality grade, moisture condition, or verification note">{{ old('notes', $priceRecord->notes) }}</textarea>
                    @error('notes')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Record status</span>
                    <select class="form-control mt-2" name="status" required>
                        <option value="draft" @selected(old('status', $priceRecord->status) === 'draft')>Draft — admin only</option>
                        <option value="published" @selected(old('status', $priceRecord->status) === 'published')>Submit for publication — independent review required</option>
                    </select>
                    @error('status')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
                </label>
            </section>

            <button class="primary-button w-full" type="submit">{{ $priceRecord->exists ? 'Save changes' : 'Save price record' }}</button>
            <a class="secondary-button w-full" href="{{ route('admin.price-records.index') }}">Cancel</a>
        </form>
    </section>
@endsection
