<?php

namespace App\Http\Controllers;

use App\Models\MarketSource;
use App\Models\PriceRecord;
use App\Models\RiceVariety;
use App\Models\User;
use App\Services\MarketIntelligenceService;
use Illuminate\View\View;

class RoleDashboardController extends Controller
{
    public function farmer(MarketIntelligenceService $intelligence): View
    {
        $prices = $intelligence->priceSummaries(RiceVariety::CATEGORY_PALAY);
        $selected = $prices->first();

        return view('pages.dashboard', $this->shared([
            'title' => 'Farmer Dashboard',
            'prices' => $prices,
            'selectedPrice' => $selected,
            'advice' => $intelligence->adviceFor($selected),
        ]));
    }

    public function trader(MarketIntelligenceService $intelligence): View
    {
        $prices = $intelligence->priceSummaries(RiceVariety::CATEGORY_PALAY);

        return view('pages.dashboards.trader', $this->shared([
            'title' => 'Trader Dashboard',
            'prices' => $prices,
            'advice' => $intelligence->adviceFor($prices->first()),
        ]));
    }

    public function consumer(MarketIntelligenceService $intelligence): View
    {
        return view('pages.dashboards.consumer', $this->shared([
            'title' => 'Consumer Dashboard',
            'prices' => $intelligence->priceSummaries(RiceVariety::CATEGORY_MILLED_RICE),
        ]));
    }

    public function admin(MarketIntelligenceService $intelligence): View
    {
        return view('pages.dashboards.admin', $this->shared([
            'title' => 'Admin Dashboard',
            'metrics' => $this->adminMetrics(),
            'lowConfidencePrices' => $intelligence->priceSummaries()
                ->whereIn('confidence', ['Low', 'Medium'])
                ->take(4),
        ]));
    }

    public function superAdmin(MarketIntelligenceService $intelligence): View
    {
        return view('pages.dashboards.super-admin', $this->shared([
            'title' => 'Super Admin Dashboard',
            'metrics' => array_merge($this->adminMetrics(), [
                'users' => User::count(),
                'admins' => User::whereHas('role', fn ($query) => $query->whereIn('slug', ['admin', 'super_admin']))->count(),
            ]),
            'lowConfidencePrices' => $intelligence->priceSummaries()
                ->whereIn('confidence', ['Low', 'Medium'])
                ->take(4),
        ]));
    }

    public function settings(): View
    {
        return view('pages.settings', $this->shared([
            'title' => 'Settings',
            'varieties' => RiceVariety::query()->active()->orderBy('name')->get(),
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function adminMetrics(): array
    {
        return [
            'published_prices' => PriceRecord::published()->count(),
            'draft_prices' => PriceRecord::where('status', 'draft')->whereNull('voided_at')->count(),
            'sources' => MarketSource::active()->count(),
            'varieties' => RiceVariety::active()->count(),
            'latest_update' => PriceRecord::published()->max('recorded_on'),
        ];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function shared(array $extra = []): array
    {
        return array_merge([
            'location' => "M'lang, North Cotabato",
            'disclaimer' => 'Advice is for decision support only and does not guarantee future prices.',
        ], $extra);
    }
}
