@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <a class="link-button" href="{{ route('admin.varieties.index') }}">← Back to rice varieties</a>
            <p class="mt-4 text-sm font-semibold text-secondary">Reference Data</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $riceVariety->exists ? 'Edit rice item' : 'Add rice item' }}</h1>
        </div>

        <form class="section-card space-y-4" method="POST" action="{{ $riceVariety->exists ? route('admin.varieties.update', $riceVariety) : route('admin.varieties.store') }}">
            @csrf
            @if ($riceVariety->exists) @method('PUT') @endif
            @if ($hasObservations)
                <div class="notice-warning text-sm">This item has historical prices, so its palay/milled-rice category is locked. Create a new item if the classification is different.</div>
            @endif
            <label class="block">
                <span class="text-sm font-semibold">Name</span>
                <input class="form-control mt-2" type="text" name="name" maxlength="255" value="{{ old('name', $riceVariety->name) }}" required>
                @error('name')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
            </label>
            <label class="block">
                <span class="text-sm font-semibold">Category</span>
                @if ($hasObservations)<input type="hidden" name="category" value="{{ $riceVariety->category }}">@endif
                <select class="form-control mt-2" name="category" required @disabled($hasObservations)>
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', $riceVariety->category) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="text-sm font-semibold">Typical maturity days <span class="font-normal text-on-surface-variant dark:text-[#c7cdc3]">(palay only)</span></span>
                <input class="form-control mt-2" type="number" name="maturity_days" min="60" max="180" value="{{ old('maturity_days', $riceVariety->maturity_days) }}" placeholder="e.g. 110">
                @error('maturity_days')<span class="mt-2 block text-xs font-semibold text-error">{{ $message }}</span>@enderror
            </label>
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-start gap-3 rounded-xl bg-surface-container-low p-3 dark:bg-white/[0.05]">
                <input class="mt-1 h-4 w-4" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $riceVariety->is_active))>
                <span><span class="block text-sm font-semibold">Active item</span><span class="mt-1 block text-xs text-on-surface-variant dark:text-[#c7cdc3]">Inactive items stay in history but cannot receive new price entries.</span></span>
            </label>
            <button class="primary-button w-full" type="submit">Save rice item</button>
        </form>
    </section>
@endsection
