@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-secondary">Reference Data</p>
                <h1 class="mt-1 text-2xl font-bold">Market sources</h1>
                <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Keep mills, buyers, retailers, and bulletins separate for transparent comparisons.</p>
            </div>
            <a class="primary-button !min-h-10 shrink-0 !px-4" href="{{ route('admin.sources.create') }}">Add</a>
        </div>

        <div class="grid gap-3">
            @forelse ($sources as $source)
                <article class="section-card">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-secondary">{{ $sourceTypes[$source->source_type] ?? $source->source_type }}</p>
                            <h2 class="mt-1 font-semibold">{{ $source->name }}</h2>
                            <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ $source->barangay }} · {{ $source->price_records_count }} record(s)</p>
                        </div>
                        <span class="chip {{ $source->is_active ? 'chip-success' : 'chip-error' }}">{{ $source->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    @if ($source->is_demo)
                        <p class="mt-3 text-xs font-semibold text-amber-800 dark:text-amber-200">Demonstration source</p>
                    @endif
                    <a class="secondary-button mt-4 w-full" href="{{ route('admin.sources.edit', $source) }}">Edit source</a>
                </article>
            @empty
                <div class="section-card text-center text-sm text-on-surface-variant dark:text-[#c7cdc3]">No market sources configured.</div>
            @endforelse
        </div>
    </section>
@endsection
