@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <a class="link-button" href="{{ route('admin.price-records.index') }}">← Back to price history</a>
            <p class="mt-4 text-sm font-semibold text-secondary">Immutable audit trail</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $priceRecord->variety?->name }} · {{ $priceRecord->recorded_on->format('M j, Y') }}</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Every create, correction, publication change, and void action is recorded with its actor and before/after values.</p>
        </div>

        <section class="section-card">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Record ID</p><p class="mt-1 font-semibold">#{{ $priceRecord->id }}</p></div>
                <div><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Source</p><p class="mt-1 font-semibold">{{ $priceRecord->source?->name }}</p></div>
                <div><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Current price</p><p class="mt-1 font-semibold">₱{{ number_format((float) $priceRecord->price_per_kg, 2) }}/kg</p></div>
                <div><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Status</p><p class="mt-1 font-semibold">{{ ucfirst($priceRecord->status) }}</p></div>
                <div><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Verification</p><p class="mt-1 font-semibold">{{ $priceRecord->verification_status === 'approved' ? 'Verified' : ucfirst($priceRecord->verification_status) }}</p></div>
            </div>
            @if ($priceRecord->verified_at)
                <p class="mt-4 text-sm text-on-surface-variant dark:text-[#c7cdc3]">Reviewed by <strong>{{ $priceRecord->verifiedBy?->name ?? 'System' }}</strong> on {{ $priceRecord->verified_at->format('M j, Y g:i A') }}{{ $priceRecord->verification_note ? ': '.$priceRecord->verification_note : '' }}</p>
            @endif
            @if ($priceRecord->void_reason)
                <div class="notice-error mt-4"><span class="font-semibold">Void reason:</span> {{ $priceRecord->void_reason }}</div>
            @endif
        </section>

        <div class="space-y-3">
            @forelse ($priceRecord->revisions as $revision)
                @php
                    $before = $revision->before_values ?? [];
                    $after = $revision->after_values ?? [];
                    $changedKeys = collect(array_unique(array_merge(array_keys($before), array_keys($after))))
                        ->filter(fn ($key) => ($before[$key] ?? null) !== ($after[$key] ?? null));
                @endphp
                <article class="section-card">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-bold">{{ \Illuminate\Support\Str::headline($revision->action) }}</p>
                            <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ $revision->actor?->name ?? 'System' }} · {{ $revision->created_at->format('M j, Y g:i A') }}</p>
                        </div>
                        <span class="chip">Revision #{{ $revision->id }}</span>
                    </div>
                    @if ($revision->reason)
                        <p class="mt-3 rounded-xl bg-surface-container-low p-3 text-sm dark:bg-white/[0.05]"><span class="font-semibold">Reason:</span> {{ $revision->reason }}</p>
                    @endif
                    @if ($changedKeys->isNotEmpty())
                        <div class="mt-3 overflow-x-auto" role="region" aria-label="Audit value changes" tabindex="0">
                            <table class="data-table">
                                <thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
                                <tbody>
                                    @foreach ($changedKeys as $key)
                                        <tr>
                                            <td class="font-semibold">{{ \Illuminate\Support\Str::headline($key) }}</td>
                                            <td>{{ is_scalar($before[$key] ?? null) ? ($before[$key] ?? '—') : json_encode($before[$key] ?? null) }}</td>
                                            <td>{{ is_scalar($after[$key] ?? null) ? ($after[$key] ?? '—') : json_encode($after[$key] ?? null) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </article>
            @empty
                <div class="notice-warning">No revision events were found for this legacy record.</div>
            @endforelse
        </div>
    </section>
@endsection
