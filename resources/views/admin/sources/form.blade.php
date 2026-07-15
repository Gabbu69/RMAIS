@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <a class="link-button" href="{{ route('admin.sources.index') }}">← Back to market sources</a>
            <p class="mt-4 text-sm font-semibold text-secondary">Reference Data</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $marketSource->exists ? 'Edit market source' : 'Add market source' }}</h1>
        </div>

        <form class="section-card space-y-4" method="POST" action="{{ $marketSource->exists ? route('admin.sources.update', $marketSource) : route('admin.sources.store') }}">
            @csrf
            @if ($marketSource->exists) @method('PUT') @endif
            @if ($hasObservations)
                <div class="notice-warning text-sm">This source has historical prices. Its type, barangay, and demo/field provenance are locked so past evidence cannot be relabeled. Create a new source if those details differ.</div>
            @endif
            <label class="block">
                <span class="text-sm font-semibold">Source name</span>
                <input class="form-control mt-2" type="text" name="name" maxlength="255" value="{{ old('name', $marketSource->name) }}" required>
                @error('name')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
            </label>
            <label class="block">
                <span class="text-sm font-semibold">Source type</span>
                @if ($hasObservations)<input type="hidden" name="source_type" value="{{ $marketSource->source_type }}">@endif
                <select class="form-control mt-2" name="source_type" required @disabled($hasObservations)>
                    @foreach ($sourceTypes as $value => $label)
                        <option value="{{ $value }}" @selected(old('source_type', $marketSource->source_type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="text-sm font-semibold">Barangay</span>
                @if ($hasObservations)<input type="hidden" name="barangay" value="{{ $marketSource->barangay }}">@endif
                <input class="form-control mt-2" type="text" name="barangay" maxlength="100" value="{{ old('barangay', $marketSource->barangay) }}" required @disabled($hasObservations)>
                @error('barangay')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
            </label>
            <label class="block">
                <span class="text-sm font-semibold">Address <span class="font-normal text-on-surface-variant dark:text-[#c7cdc3]">(optional)</span></span>
                <input class="form-control mt-2" type="text" name="address" maxlength="255" value="{{ old('address', $marketSource->address) }}">
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-semibold">Contact person</span>
                    <input class="form-control mt-2" type="text" name="contact_person" maxlength="255" value="{{ old('contact_person', $marketSource->contact_person) }}">
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Contact number</span>
                    <input class="form-control mt-2" type="text" name="contact_number" maxlength="30" value="{{ old('contact_number', $marketSource->contact_number) }}">
                </label>
            </div>
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-start gap-3 rounded-xl bg-surface-container-low p-3 dark:bg-white/[0.05]">
                <input class="mt-1 h-4 w-4" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $marketSource->is_active))>
                <span><span class="block text-sm font-semibold">Active source</span><span class="mt-1 block text-xs text-on-surface-variant dark:text-[#c7cdc3]">Only active sources can be used for new entries.</span></span>
            </label>
            <input type="hidden" name="is_demo" value="{{ $hasObservations ? (int) $marketSource->is_demo : 0 }}">
            <label class="flex items-start gap-3 rounded-xl bg-surface-container-low p-3 dark:bg-white/[0.05]">
                <input class="mt-1 h-4 w-4" type="checkbox" name="is_demo" value="1" @checked((bool) old('is_demo', $marketSource->is_demo)) @disabled($hasObservations)>
                <span><span class="block text-sm font-semibold">Demonstration source</span><span class="mt-1 block text-xs text-on-surface-variant dark:text-[#c7cdc3]">Public screens will display a warning when this source contributes to a price.</span></span>
            </label>
            <button class="primary-button w-full" type="submit">Save market source</button>
        </form>
    </section>
@endsection
