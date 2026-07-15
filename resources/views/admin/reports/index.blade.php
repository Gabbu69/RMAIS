@extends('layouts.app')

@section('content')
    <section class="space-y-4">
        <div>
            <p class="text-sm font-semibold text-secondary">Reports and Analytics</p>
            <h1 class="mt-1 text-2xl font-bold">Published market summary</h1>
            <p class="mt-2 text-sm leading-6 text-on-surface-variant dark:text-[#c7cdc3]">Filter published observations, review descriptive statistics, and export the exact source-backed rows.</p>
        </div>

        <form class="section-card space-y-3" method="GET" action="{{ route('admin.reports.index') }}">
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block">
                    <span class="text-xs font-semibold">Evidence set</span>
                    <select class="form-control mt-1" name="data_scope">
                        <option value="real" @selected($filters['data_scope'] === 'real')>Verified field data</option>
                        <option value="demo" @selected($filters['data_scope'] === 'demo')>Demonstration data</option>
                    </select>
                </label>
                <label class="block">
                    <span class="text-xs font-semibold">Rice item</span>
                    <select class="form-control mt-1" name="rice_variety_id">
                        <option value="">All items</option>
                        @foreach ($varieties as $variety)
                            <option value="{{ $variety->id }}" @selected(($filters['rice_variety_id'] ?? null) == $variety->id)>{{ $variety->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-xs font-semibold">Source type</span>
                    <select class="form-control mt-1" name="source_type">
                        <option value="">All source types</option>
                        @foreach ($sourceTypes as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['source_type'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-xs font-semibold">From</span>
                    <input class="form-control mt-1" type="date" name="from" value="{{ $filters['from'] }}" required>
                </label>
                <label class="block">
                    <span class="text-xs font-semibold">To</span>
                    <input class="form-control mt-1" type="date" name="to" value="{{ $filters['to'] }}" required>
                </label>
            </div>
            <div class="flex gap-2">
                <button class="secondary-button flex-1" type="submit">Update report</button>
                <button class="primary-button flex-1" type="submit" formaction="{{ route('admin.reports.export') }}" formmethod="GET">Export current filters</button>
            </div>
        </form>

        @if ($filters['data_scope'] === 'demo')
            <div class="notice-warning">
                This report contains demonstration observations only. Exported rows are labeled and must not be cited as official M'lang market evidence.
            </div>
        @else
            <div class="notice-success">
                This report is restricted to verified field-data sources; seeded demonstration observations are excluded.
            </div>
        @endif

        @if (! $report['is_comparable'] && $report['metrics']['variety_count'] > 1)
            <div class="notice-warning">
                Select one rice or palay item to calculate a headline average, range, and daily trend. Combining unlike products into one peso-per-kilogram figure would be misleading.
            </div>
        @endif

        <div class="grid grid-cols-2 gap-3">
            <div class="metric-card"><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Daily mean / kg</p><p class="mt-2 text-xl font-bold">{{ $report['metrics']['average'] === null ? '—' : '₱'.number_format($report['metrics']['average'], 2) }}</p></div>
            <div class="metric-card"><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Observations</p><p class="mt-2 text-xl font-bold">{{ number_format($report['metrics']['record_count']) }}</p></div>
            <div class="metric-card"><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Minimum / kg</p><p class="mt-2 text-xl font-bold">{{ $report['metrics']['minimum'] === null ? '—' : '₱'.number_format($report['metrics']['minimum'], 2) }}</p></div>
            <div class="metric-card"><p class="text-xs text-on-surface-variant dark:text-[#c7cdc3]">Maximum / kg</p><p class="mt-2 text-xl font-bold">{{ $report['metrics']['maximum'] === null ? '—' : '₱'.number_format($report['metrics']['maximum'], 2) }}</p></div>
        </div>

        <section class="section-card">
            <div class="flex items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Daily average trend</h2>
                    <p class="mt-1 text-xs text-on-surface-variant dark:text-[#c7cdc3]">Each day has equal weight. Descriptive only; not a forecast.</p>
                </div>
                <span class="chip">{{ $report['metrics']['source_count'] }} source(s)</span>
            </div>
            <div class="mt-5 space-y-3">
                @if (! $report['is_comparable'])
                    <p class="text-sm text-on-surface-variant dark:text-[#c7cdc3]">Choose one item above to produce a comparable daily series.</p>
                @else
                    @forelse ($report['daily_averages'] as $day)
                        <div>
                            <div class="mb-1 flex justify-between gap-3 text-xs">
                                <span>{{ \Illuminate\Support\Carbon::parse($day['date'])->format('M j') }}</span>
                                <span class="font-semibold">₱{{ number_format($day['average'], 2) }} · {{ $day['count'] }} obs.</span>
                            </div>
                            <div class="h-3 rounded-full bg-surface-container-high dark:bg-white/10">
                                <div class="h-3 rounded-full bg-primary dark:bg-[#91d78a]" style="width: {{ $day['bar_percent'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-on-surface-variant dark:text-[#c7cdc3]">No published observations match this report.</p>
                    @endforelse
                @endif
            </div>
        </section>

        <section class="section-card !p-0 overflow-hidden">
            <div class="border-b border-outline-variant/70 p-4 dark:border-white/10">
                <h2 class="text-lg font-semibold">Breakdown by rice item</h2>
            </div>
            <div class="overflow-x-auto" role="region" aria-label="Report breakdown by rice item" tabindex="0">
                <table class="data-table">
                    <thead><tr><th>Item</th><th>Daily mean</th><th>Observed range</th><th>Days</th><th>Records</th><th>Sources</th></tr></thead>
                    <tbody>
                        @forelse ($report['variety_breakdown'] as $row)
                            <tr>
                                <td class="font-semibold">{{ $row['name'] }}</td>
                                <td>₱{{ number_format($row['average'], 2) }}</td>
                                <td>₱{{ number_format($row['minimum'], 2) }}–₱{{ number_format($row['maximum'], 2) }}</td>
                                <td>{{ $row['days'] }}</td>
                                <td>{{ $row['records'] }}</td>
                                <td>{{ $row['sources'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-on-surface-variant dark:text-[#c7cdc3]">No report data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection
