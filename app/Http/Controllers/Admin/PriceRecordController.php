<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PriceRecordRequest;
use App\Models\MarketSource;
use App\Models\PriceRecord;
use App\Models\RiceVariety;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PriceRecordController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), array_keys(PriceRecord::STATUSES), true)
            ? $request->query('status')
            : null;
        $verificationStatus = in_array($request->query('verification_status'), array_keys(PriceRecord::VERIFICATION_STATUSES), true)
            ? $request->query('verification_status')
            : null;

        $records = PriceRecord::query()
            ->with(['variety', 'source', 'encodedBy', 'updatedBy', 'verifiedBy', 'voidedBy'])
            ->withCount('revisions')
            ->when($request->integer('rice_variety_id'), fn ($query, $id) => $query->where('rice_variety_id', $id))
            ->when($request->integer('market_source_id'), fn ($query, $id) => $query->where('market_source_id', $id))
            ->when($status === 'voided', fn ($query) => $query->whereNotNull('voided_at'))
            ->when($status !== null && $status !== 'voided', fn ($query) => $query->where('status', $status)->whereNull('voided_at'))
            ->when($verificationStatus, fn ($query, $value) => $query->where('verification_status', $value))
            ->orderByDesc('recorded_on')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.prices.index', [
            'title' => 'Price Records',
            'location' => "M'lang, North Cotabato",
            'records' => $records,
            'varieties' => RiceVariety::query()->orderBy('name')->get(),
            'sources' => MarketSource::query()->orderBy('name')->get(),
            'statuses' => PriceRecord::STATUSES,
            'selectedStatus' => $status,
            'verificationStatuses' => PriceRecord::VERIFICATION_STATUSES,
            'selectedVerificationStatus' => $verificationStatus,
        ]);
    }

    public function create(): View
    {
        return view('admin.prices.form', $this->formData(new PriceRecord([
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
            'status' => 'draft',
        ])));
    }

    public function show(PriceRecord $priceRecord): View
    {
        $priceRecord->load([
            'variety',
            'source',
            'encodedBy',
            'updatedBy',
            'verifiedBy',
            'voidedBy',
            'revisions.actor',
        ]);

        return view('admin.prices.show', [
            'title' => 'Price Record Audit',
            'location' => "M'lang, North Cotabato",
            'priceRecord' => $priceRecord,
        ]);
    }

    public function store(PriceRecordRequest $request): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request): void {
                $record = PriceRecord::create(array_merge($request->validated(), [
                    'encoded_by_user_id' => $request->user()->id,
                    'updated_by_user_id' => $request->user()->id,
                    'verification_status' => 'pending',
                    'verified_by_user_id' => null,
                    'verified_at' => null,
                    'verification_note' => null,
                ]));

                $record->revisions()->create([
                    'actor_user_id' => $request->user()->id,
                    'action' => 'created',
                    'after_values' => $record->auditSnapshot(),
                    'reason' => 'Initial observation entry.',
                ]);
            });
        } catch (QueryException $exception) {
            $this->throwIfDuplicateObservation($exception);
        }

        return redirect()
            ->route('admin.price-records.index')
            ->with('status', $request->validated('status') === 'published'
                ? 'Price record submitted. A different administrator must verify it before it appears publicly.'
                : 'Draft price record saved successfully.');
    }

    public function edit(PriceRecord $priceRecord): View
    {
        abort_if($priceRecord->voided_at !== null, 422, 'Voided records cannot be edited.');

        return view('admin.prices.form', $this->formData($priceRecord));
    }

    public function update(PriceRecordRequest $request, PriceRecord $priceRecord): RedirectResponse
    {
        abort_if($priceRecord->voided_at !== null, 422, 'Voided records cannot be edited.');

        $before = $priceRecord->auditSnapshot();

        try {
            DB::transaction(function () use ($request, $priceRecord, $before): void {
                $priceRecord->update(array_merge($request->validated(), [
                    'updated_by_user_id' => $request->user()->id,
                    'verification_status' => 'pending',
                    'verified_by_user_id' => null,
                    'verified_at' => null,
                    'verification_note' => null,
                ]));

                $priceRecord->revisions()->create([
                    'actor_user_id' => $request->user()->id,
                    'action' => 'updated',
                    'before_values' => $before,
                    'after_values' => $priceRecord->auditSnapshot(),
                    'reason' => $request->validated('notes') ?: 'Price record corrected or publication state changed.',
                ]);
            });
        } catch (QueryException $exception) {
            $this->throwIfDuplicateObservation($exception);
        }

        return redirect()
            ->route('admin.price-records.index')
            ->with('status', $request->validated('status') === 'published'
                ? 'Changes saved. A different administrator must verify this record before it appears publicly.'
                : 'Draft price record updated successfully.');
    }

    public function verify(Request $request, PriceRecord $priceRecord): RedirectResponse
    {
        $validated = $request->validate([
            'verification_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $priceRecord, $validated): void {
            $lockedRecord = PriceRecord::query()->whereKey($priceRecord->getKey())->lockForUpdate()->firstOrFail();

            abort_if($lockedRecord->voided_at !== null, 422, 'Voided records cannot be verified.');
            abort_unless($lockedRecord->status === 'published', 422, 'Only submitted records can be verified.');
            abort_unless($lockedRecord->verification_status === 'pending', 422, 'Only records awaiting verification can be approved.');
            abort_if(
                in_array($request->user()->id, array_filter([
                    $lockedRecord->encoded_by_user_id,
                    $lockedRecord->updated_by_user_id,
                ]), true),
                422,
                'A price record must be verified by an administrator who did not encode or last update it.',
            );

            $before = $lockedRecord->auditSnapshot();

            $lockedRecord->update([
                'verification_status' => 'approved',
                'verified_by_user_id' => $request->user()->id,
                'verified_at' => now(),
                'verification_note' => $validated['verification_note'] ?? null,
            ]);

            $lockedRecord->revisions()->create([
                'actor_user_id' => $request->user()->id,
                'action' => 'verified',
                'before_values' => $before,
                'after_values' => $lockedRecord->auditSnapshot(),
                'reason' => $validated['verification_note'] ?? 'Independent publication verification completed.',
            ]);
        });

        return redirect()->route('admin.price-records.index')->with('status', 'Price record verified and released to public calculations.');
    }

    public function reject(Request $request, PriceRecord $priceRecord): RedirectResponse
    {
        $validated = $request->validate([
            'verification_note' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $priceRecord, $validated): void {
            $lockedRecord = PriceRecord::query()->whereKey($priceRecord->getKey())->lockForUpdate()->firstOrFail();

            abort_if($lockedRecord->voided_at !== null, 422, 'Voided records cannot be reviewed.');
            abort_unless(
                $lockedRecord->status === 'published' && $lockedRecord->verification_status === 'pending',
                422,
                'Only submitted records awaiting verification can be rejected.',
            );
            abort_if(
                in_array($request->user()->id, array_filter([
                    $lockedRecord->encoded_by_user_id,
                    $lockedRecord->updated_by_user_id,
                ]), true),
                422,
                'A price record must be reviewed by an administrator who did not encode or last update it.',
            );

            $before = $lockedRecord->auditSnapshot();

            $lockedRecord->update([
                'status' => 'draft',
                'verification_status' => 'rejected',
                'verified_by_user_id' => $request->user()->id,
                'verified_at' => now(),
                'verification_note' => $validated['verification_note'],
                'updated_by_user_id' => $lockedRecord->updated_by_user_id,
            ]);

            $lockedRecord->revisions()->create([
                'actor_user_id' => $request->user()->id,
                'action' => 'verification_rejected',
                'before_values' => $before,
                'after_values' => $lockedRecord->auditSnapshot(),
                'reason' => $validated['verification_note'],
            ]);
        });

        return redirect()->route('admin.price-records.index')->with('status', 'Price record returned to draft with the review reason recorded.');
    }

    public function destroy(Request $request, PriceRecord $priceRecord): RedirectResponse
    {
        $validated = $request->validate([
            'void_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        if ($priceRecord->voided_at === null) {
            DB::transaction(function () use ($request, $priceRecord, $validated): void {
                $before = $priceRecord->auditSnapshot();

                $priceRecord->update([
                    'status' => 'voided',
                    'voided_at' => now(),
                    'voided_by_user_id' => $request->user()->id,
                    'updated_by_user_id' => $request->user()->id,
                    'void_reason' => $validated['void_reason'],
                ]);

                $priceRecord->revisions()->create([
                    'actor_user_id' => $request->user()->id,
                    'action' => 'voided',
                    'before_values' => $before,
                    'after_values' => $priceRecord->auditSnapshot(),
                    'reason' => $validated['void_reason'],
                ]);
            });
        }

        return redirect()
            ->route('admin.price-records.index')
            ->with('status', 'Price record was voided and retained in the audit history.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(PriceRecord $priceRecord): array
    {
        return [
            'title' => $priceRecord->exists ? 'Edit Price Record' : 'Add Price Record',
            'location' => "M'lang, North Cotabato",
            'priceRecord' => $priceRecord,
            'varieties' => RiceVariety::query()->active()->orderBy('category')->orderBy('name')->get(),
            'sources' => MarketSource::query()->active()->orderBy('source_type')->orderBy('name')->get(),
            'methods' => PriceRecord::COLLECTION_METHODS,
        ];
    }

    private function throwIfDuplicateObservation(QueryException $exception): never
    {
        $message = strtolower($exception->getMessage());

        if (str_contains($message, 'active_observation_key') || ($exception->errorInfo[0] ?? null) === '23000') {
            throw ValidationException::withMessages([
                'recorded_on' => 'A non-voided price for this item, source, and date already exists.',
            ]);
        }

        throw $exception;
    }
}
