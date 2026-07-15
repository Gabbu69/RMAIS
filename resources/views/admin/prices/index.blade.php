@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-secondary">Administration</p>
                <h1 class="mt-1 text-2xl font-bold">Price record history</h1>
                <p class="mt-2 text-sm text-on-surface-variant dark:text-[#c7cdc3]">Review published, draft, and voided entries with their source trail.</p>
            </div>
            <a class="primary-button !min-h-10 shrink-0 !px-4" href="{{ route('admin.price-records.create') }}">Add</a>
        </div>

        <form class="section-card space-y-3" method="GET" action="{{ route('admin.price-records.index') }}">
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block">
                    <span class="text-xs font-semibold">Rice item</span>
                    <select class="form-control mt-1" name="rice_variety_id">
                        <option value="">All items</option>
                        @foreach ($varieties as $variety)
                            <option value="{{ $variety->id }}" @selected(request('rice_variety_id') == $variety->id)>{{ $variety->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-xs font-semibold">Market source</span>
                    <select class="form-control mt-1" name="market_source_id">
                        <option value="">All sources</option>
                        @foreach ($sources as $source)
                            <option value="{{ $source->id }}" @selected(request('market_source_id') == $source->id)>{{ $source->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-xs font-semibold">Status</span>
                    <select class="form-control mt-1" name="status">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-xs font-semibold">Independent verification</span>
                    <select class="form-control mt-1" name="verification_status">
                        <option value="">All verification states</option>
                        @foreach ($verificationStatuses as $value => $label)
                            <option value="{{ $value }}" @selected($selectedVerificationStatus === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="flex items-end gap-2">
                    <button class="secondary-button flex-1" type="submit">Filter</button>
                    <a class="secondary-button !px-4" href="{{ route('admin.price-records.index') }}" aria-label="Clear filters">Clear</a>
                </div>
            </div>
        </form>

        <div class="section-card !p-0 overflow-hidden">
            <div class="overflow-x-auto" role="region" aria-label="Price records table" tabindex="0">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date and item</th>
                            <th>Source</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Audit</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr>
                                <td>
                                    <p class="font-semibold">{{ $record->variety?->name }}</p>
                                    <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ $record->recorded_on->format('M j, Y') }}</p>
                                </td>
                                <td>
                                    <p class="font-medium">{{ $record->source?->name }}</p>
                                    <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">{{ $record->source?->barangay }}</p>
                                </td>
                                <td class="font-semibold">₱{{ number_format((float) $record->price_per_kg, 2) }}/kg</td>
                                <td>
                                    @php
                                        $statusClass = match ($record->status) {
                                            'published' => 'chip-success',
                                            'draft' => 'chip-warning',
                                            default => 'chip-error',
                                        };
                                    @endphp
                                    <span class="chip {{ $statusClass }}">{{ $statuses[$record->status] ?? ucfirst($record->status) }}</span>
                                    @php
                                        $verificationClass = match ($record->verification_status) {
                                            'approved' => 'chip-success',
                                            'rejected' => 'chip-error',
                                            default => 'chip-warning',
                                        };
                                    @endphp
                                    <span class="chip {{ $verificationClass }} mt-1">{{ $verificationStatuses[$record->verification_status] ?? ucfirst($record->verification_status) }}</span>
                                </td>
                                <td class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">
                                    <p>Encoded by {{ $record->encodedBy?->name ?? 'System' }}</p>
                                    <p class="mt-1">{{ $record->revisions_count }} audit event(s)</p>
                                    @if ($record->voided_at)
                                        <p class="mt-1">Voided by {{ $record->voidedBy?->name ?? 'System' }}</p>
                                        <p class="mt-1 max-w-xs"><span class="font-semibold">Reason:</span> {{ $record->void_reason }}</p>
                                    @elseif ($record->updated_at->gt($record->created_at))
                                        <p class="mt-1">Updated by {{ $record->updatedBy?->name ?? 'System' }}</p>
                                    @endif
                                    @if ($record->verified_at)
                                        <p class="mt-1">Reviewed by {{ $record->verifiedBy?->name ?? 'System' }}</p>
                                    @endif
                                </td>
                                <td>
                                    @if (! $record->voided_at)
                                        <div class="flex flex-col items-start gap-2">
                                            <a class="link-button" href="{{ route('admin.price-records.show', $record) }}">Audit details</a>
                                            <a class="link-button" href="{{ route('admin.price-records.edit', $record) }}">Edit</a>
                                            @if ($record->status === 'published' && $record->verification_status === 'pending')
                                                @php($canReview = ! in_array(auth()->id(), array_filter([$record->encoded_by_user_id, $record->updated_by_user_id]), true))
                                                @if ($canReview)
                                                    <details>
                                                        <summary class="cursor-pointer text-xs font-semibold text-primary dark:text-[#91d78a]">Verify publication</summary>
                                                        <form class="mt-2 w-56 space-y-2" method="POST" action="{{ route('admin.price-records.verify', $record) }}" onsubmit="return confirm('Approve this price for public calculations? Confirm that you checked the source, date, item, and amount.')">
                                                            @csrf
                                                            <label class="block text-xs font-semibold" for="verify_note_{{ $record->id }}">Verification note (optional)</label>
                                                            <textarea class="form-control !min-h-20 text-xs" id="verify_note_{{ $record->id }}" name="verification_note" maxlength="1000" placeholder="What evidence did you check?"></textarea>
                                                            <button class="primary-button !min-h-9 w-full !px-3" type="submit">Approve verified price</button>
                                                        </form>
                                                    </details>
                                                    <details>
                                                        <summary class="cursor-pointer text-xs font-semibold text-error">Reject submission</summary>
                                                        <form class="mt-2 w-56 space-y-2" method="POST" action="{{ route('admin.price-records.reject', $record) }}" onsubmit="return confirm('Return this submission to draft with the stated correction reason?')">
                                                            @csrf
                                                            <label class="block text-xs font-semibold" for="reject_note_{{ $record->id }}">Correction reason (required)</label>
                                                            <textarea class="form-control !min-h-20 text-xs" id="reject_note_{{ $record->id }}" name="verification_note" minlength="10" maxlength="1000" placeholder="Explain what must be corrected" required></textarea>
                                                            <button class="secondary-button !min-h-9 w-full !px-3 text-error" type="submit">Return to draft</button>
                                                        </form>
                                                    </details>
                                                @else
                                                    <p class="max-w-48 text-xs text-on-surface-variant dark:text-[#c7cdc3]">Another administrator must review this entry.</p>
                                                @endif
                                            @endif
                                            <details>
                                                <summary class="cursor-pointer text-xs font-semibold text-error">Void record</summary>
                                                <form class="mt-2 w-56 space-y-2" method="POST" action="{{ route('admin.price-records.destroy', $record) }}" onsubmit="return confirm('Void this record? It will be removed from public calculations but kept in audit history.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <label class="block text-xs font-semibold" for="void_reason_{{ $record->id }}">Required reason</label>
                                                    <textarea class="form-control !min-h-20 text-xs" id="void_reason_{{ $record->id }}" name="void_reason" minlength="10" maxlength="1000" placeholder="State why this observation is invalid" required></textarea>
                                                    <button class="secondary-button !min-h-9 w-full !px-3 text-error" type="submit">Confirm void</button>
                                                </form>
                                            </details>
                                        </div>
                                    @else
                                        <a class="link-button" href="{{ route('admin.price-records.show', $record) }}">Audit details</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-on-surface-variant dark:text-[#c7cdc3]">No records match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $records->links() }}
    </section>
@endsection
