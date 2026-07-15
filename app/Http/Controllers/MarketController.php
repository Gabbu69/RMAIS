<?php

namespace App\Http\Controllers;

use App\Models\RiceVariety;
use App\Services\MarketIntelligenceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketController extends Controller
{
    private const DISCLAIMER = 'Advice is for decision support only and does not guarantee future prices.';

    public function home(MarketIntelligenceService $intelligence): View
    {
        $summaries = $intelligence->priceSummaries();
        $featured = $summaries->firstWhere('category', RiceVariety::CATEGORY_PALAY) ?? $summaries->first();
        $featuredPrices = collect([
            $featured,
            $summaries->firstWhere('category', RiceVariety::CATEGORY_MILLED_RICE),
        ])->filter()->unique('variety_id')->values();

        return view('pages.home', $this->shared([
            'title' => 'RMAIS',
            'prices' => $featuredPrices,
            'advice' => $intelligence->adviceFor($featured),
            'hasDemoData' => $featuredPrices->contains('is_demo', true),
        ]));
    }

    public function prices(Request $request, MarketIntelligenceService $intelligence): View
    {
        $category = in_array($request->query('category'), [
            RiceVariety::CATEGORY_PALAY,
            RiceVariety::CATEGORY_MILLED_RICE,
        ], true) ? $request->query('category') : null;
        $summaries = $intelligence->priceSummaries($category);

        return view('pages.prices', $this->shared([
            'title' => 'Price Board',
            'prices' => $summaries,
            'selectedCategory' => $category,
            'hasDemoData' => $summaries->contains('is_demo', true),
            'latestUpdate' => $summaries->max('recorded_on'),
        ]));
    }

    public function advisor(Request $request, MarketIntelligenceService $intelligence): View
    {
        $summaries = $intelligence->priceSummaries();
        $selected = $summaries->firstWhere('variety_id', $request->integer('variety'))
            ?? $summaries->firstWhere('category', RiceVariety::CATEGORY_PALAY)
            ?? $summaries->first();

        return view('pages.advisor', $this->shared([
            'title' => 'Smart Recommendation',
            'prices' => $summaries,
            'selectedPrice' => $selected,
            'advice' => $intelligence->adviceFor($selected),
            'hasDemoData' => (bool) ($selected['is_demo'] ?? false),
        ]));
    }

    public function offlineSnapshot(MarketIntelligenceService $intelligence): View
    {
        $summaries = $intelligence->priceSummaries(RiceVariety::CATEGORY_PALAY);

        return view('pages.offline-market', [
            'title' => 'Saved Public Palay Prices',
            'location' => "M'lang, North Cotabato",
            'prices' => $summaries,
            'generatedAt' => now(),
            'latestUpdate' => $summaries->max('recorded_on'),
            'hasDemoData' => $summaries->contains('is_demo', true),
        ]);
    }

    public function comparison(MarketIntelligenceService $intelligence): View
    {
        $offers = $intelligence->latestRetailOffers();

        return view('pages.consumer-comparison', $this->shared([
            'title' => 'Consumer Comparison',
            'offers' => $offers,
            'hasDemoData' => $offers->contains('is_demo', true),
        ]));
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function shared(array $extra = []): array
    {
        return array_merge([
            'location' => "M'lang, North Cotabato",
            'disclaimer' => self::DISCLAIMER,
        ], $extra);
    }
}
