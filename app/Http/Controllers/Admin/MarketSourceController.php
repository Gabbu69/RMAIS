<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketSourceRequest;
use App\Models\MarketSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MarketSourceController extends Controller
{
    public function index(): View
    {
        return view('admin.sources.index', [
            'title' => 'Market Sources',
            'location' => "M'lang, North Cotabato",
            'sources' => MarketSource::query()->withCount('priceRecords')->orderBy('name')->get(),
            'sourceTypes' => MarketSource::TYPES,
        ]);
    }

    public function create(): View
    {
        return view('admin.sources.form', $this->formData(new MarketSource([
            'is_active' => true,
            'is_demo' => false,
        ])));
    }

    public function store(MarketSourceRequest $request): RedirectResponse
    {
        MarketSource::create($request->validated());

        return redirect()->route('admin.sources.index')->with('status', 'Market source added.');
    }

    public function edit(MarketSource $marketSource): View
    {
        return view('admin.sources.form', $this->formData($marketSource));
    }

    public function update(MarketSourceRequest $request, MarketSource $marketSource): RedirectResponse
    {
        $marketSource->update($request->validated());

        return redirect()->route('admin.sources.index')->with('status', 'Market source updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(MarketSource $marketSource): array
    {
        return [
            'title' => $marketSource->exists ? 'Edit Market Source' : 'Add Market Source',
            'location' => "M'lang, North Cotabato",
            'marketSource' => $marketSource,
            'sourceTypes' => MarketSource::TYPES,
            'hasObservations' => $marketSource->exists && $marketSource->priceRecords()->exists(),
        ];
    }
}
