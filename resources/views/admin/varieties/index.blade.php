@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-secondary">Reference Data</p>
                <h1 class="mt-1 text-2xl font-bold">Rice varieties and items</h1>
                <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Configure only locally monitored products. Palay maturity days power the planting planner.</p>
            </div>
            <a class="primary-button !min-h-10 shrink-0 !px-4" href="{{ route('admin.varieties.create') }}">Add</a>
        </div>

        <div class="grid gap-3">
            @forelse ($varieties as $variety)
                <article class="section-card">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-secondary">{{ $variety->category === 'palay' ? 'Palay' : 'Milled Rice' }}</p>
                            <h2 class="mt-1 font-semibold">{{ $variety->name }}</h2>
                            <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">
                                {{ $variety->price_records_count }} record(s)
                                @if ($variety->maturity_days) · {{ $variety->maturity_days }} maturity days @endif
                            </p>
                        </div>
                        <span class="chip {{ $variety->is_active ? 'chip-success' : 'chip-error' }}">{{ $variety->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <a class="secondary-button mt-4 w-full" href="{{ route('admin.varieties.edit', $variety) }}">Edit item</a>
                </article>
            @empty
                <div class="section-card text-center text-sm text-on-surface-variant dark:text-[#c7cdc3]">No rice items configured.</div>
            @endforelse
        </div>
    </section>
@endsection
