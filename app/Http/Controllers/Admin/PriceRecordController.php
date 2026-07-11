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

        $records = PriceRecord::query()
            ->with(['variety', 'source', 'encodedBy', 'updatedBy', 'voidedBy', 'revisions.actor'])
            ->withCount('revisions')
            ->when($request->integer('rice_variety_id'), fn ($query, $id) => $query->where('rice_variety_id', $id))
            ->when($request->integer('market_source_id'), fn ($query, $id) => $query->where('market_source_id', $id))
            ->when($status === 'voided', fn ($query) => $query->whereNotNull('voided_at'))
            ->when($status !== null && $status !== 'voided', fn ($query) => $query->where('status', $status)->whereNull('voided_at'))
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
            ->with('status', 'Price record saved successfully.');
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
            ->with('status', 'Price record updated successfully.');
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
