<?php

namespace App\Http\Controllers;

use App\Models\FarmerSaleOutcome;
use App\Models\MarketSource;
use App\Models\RiceVariety;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FarmerSaleOutcomeController extends Controller
{
    public function index(Request $request): View
    {
        $outcomes = $request->user()->saleOutcomes()
            ->with(['variety', 'source'])
            ->latest('sold_on')
            ->latest('id')
            ->paginate(10);

        return view('pages.farmer-outcomes', [
            'title' => __('farmer.outcomes.title'),
            'location' => "M'lang, North Cotabato",
            'outcomes' => $outcomes,
            'varieties' => RiceVariety::query()->active()->where('category', RiceVariety::CATEGORY_PALAY)->orderBy('name')->get(),
            'sources' => MarketSource::query()
                ->active()
                ->whereIn('source_type', ['rice_mill', 'buy_and_sell'])
                ->orderBy('barangay')
                ->orderBy('name')
                ->get(),
            'totalNetIncome' => (float) $request->user()->saleOutcomes()->sum('net_income'),
            'adviceActions' => FarmerSaleOutcome::ADVICE_ACTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rice_variety_id' => [
                'required',
                'integer',
                Rule::exists('rice_varieties', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->where('category', RiceVariety::CATEGORY_PALAY)),
            ],
            'market_source_id' => [
                'nullable',
                'integer',
                Rule::exists('market_sources', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->whereIn('source_type', ['rice_mill', 'buy_and_sell'])),
            ],
            'sold_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.now()->subYears(2)->toDateString()],
            'weight_kg' => ['required', 'numeric', 'min:1', 'max:100000'],
            'price_per_kg' => ['required', 'numeric', 'min:1', 'max:500'],
            'transport_cost' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'other_deductions' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'advice_action' => [
                Rule::requiredIf(fn () => in_array($request->input('followed_advice'), ['1', '0'], true)),
                'nullable',
                Rule::in(FarmerSaleOutcome::ADVICE_ACTIONS),
            ],
            'followed_advice' => ['nullable', Rule::in(['1', '0', 'unsure'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $weight = (float) $validated['weight_kg'];
        $price = (float) $validated['price_per_kg'];
        $transport = (float) ($validated['transport_cost'] ?? 0);
        $deductions = (float) ($validated['other_deductions'] ?? 0);

        FarmerSaleOutcome::create([
            ...$validated,
            'user_id' => $request->user()->id,
            'transport_cost' => $transport,
            'other_deductions' => $deductions,
            'net_income' => round(($weight * $price) - $transport - $deductions, 2),
            'advice_action' => $validated['advice_action'] ?? null,
            'followed_advice' => match ($validated['followed_advice'] ?? 'unsure') {
                '1' => true,
                '0' => false,
                default => null,
            },
        ]);

        return redirect()->route('farmer.outcomes.index')->with('status', __('farmer.outcomes.saved'));
    }
}
