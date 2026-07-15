<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketSource;
use App\Models\RiceVariety;
use App\Services\MarketReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, MarketReportService $reports): View
    {
        $filters = $this->filters($request);

        return view('admin.reports.index', [
            'title' => 'Market Reports',
            'location' => "M'lang, North Cotabato",
            'filters' => $filters,
            'report' => $reports->build($filters),
            'varieties' => RiceVariety::query()->orderBy('name')->get(),
            'sourceTypes' => MarketSource::TYPES,
        ]);
    }

    public function export(Request $request, MarketReportService $reports): StreamedResponse
    {
        $filters = $this->filters($request);
        $records = $reports->query($filters)->with('verifiedBy')->get();
        $filename = 'rmais-price-report-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($records): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Record ID',
                'Date',
                'Rice Variety',
                'Category',
                'Source',
                'Source Type',
                'Source Active',
                'Data Scope',
                'Barangay',
                'Price per kg',
                'Collection Method',
                'Reference Number',
                'Notes',
                'Encoded By',
                'Verified By',
                'Verified At',
                'Verification Note',
            ]);

            foreach ($records as $record) {
                fputcsv($output, array_map(fn ($value) => $this->csvCell($value), [
                    $record->id,
                    $record->recorded_on->format('Y-m-d'),
                    $record->variety?->name,
                    $record->variety?->category,
                    $record->source?->name,
                    $record->source?->source_type,
                    $record->source?->is_active ? 'Yes' : 'No',
                    $record->source?->is_demo ? 'Demonstration' : 'Verified field data',
                    $record->source?->barangay,
                    $record->price_per_kg,
                    $record->collection_method,
                    $record->reference_number,
                    $record->notes,
                    $record->encodedBy?->name,
                    $record->verifiedBy?->name,
                    $record->verified_at?->format('Y-m-d H:i:s'),
                    $record->verification_note,
                ]));
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        $validated = validator([
            'rice_variety_id' => $request->query('rice_variety_id'),
            'source_type' => $request->query('source_type'),
            'from' => $request->query('from', now()->subDays(30)->toDateString()),
            'to' => $request->query('to', now()->toDateString()),
            'data_scope' => $request->query(
                'data_scope',
                app()->environment('local') ? 'demo' : 'real',
            ),
        ], [
            'rice_variety_id' => ['nullable', 'integer', 'exists:rice_varieties,id'],
            'source_type' => ['nullable', Rule::in(array_keys(MarketSource::TYPES))],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'data_scope' => ['required', Rule::in(['real', 'demo'])],
        ])->validate();

        if (Carbon::parse($validated['from'])->diffInDays(Carbon::parse($validated['to'])) > 366) {
            throw ValidationException::withMessages([
                'to' => 'Reports are limited to a maximum range of 366 days.',
            ]);
        }

        return $validated;
    }

    private function csvCell(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
