<?php

namespace App\Http\Controllers;

use App\Models\RiceVariety;
use App\Services\FarmerDecisionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FarmerDecisionController extends Controller
{
    public function __invoke(Request $request, FarmerDecisionService $decisions): View
    {
        $varieties = RiceVariety::query()
            ->active()
            ->where('category', RiceVariety::CATEGORY_PALAY)
            ->orderBy('name')
            ->get();

        $validated = validator($request->query(), [
            'rice_variety_id' => ['nullable', 'integer', Rule::in($varieties->pluck('id')->all())],
            'weight_kg' => ['nullable', 'numeric', 'min:1', 'max:100000'],
            'transport' => ['nullable', 'array'],
            'transport.*' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'deductions' => ['nullable', 'array'],
            'deductions.*' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'calculate' => ['nullable', 'boolean'],
        ])->validate();

        $selectedVariety = $varieties->firstWhere('id', (int) ($validated['rice_variety_id'] ?? 0))
            ?? $varieties->first();
        $weightKg = round((float) ($validated['weight_kg'] ?? 1000), 2);
        $offers = $selectedVariety
            ? $decisions->buyerOffers(
                $selectedVariety,
                $weightKg,
                $validated['transport'] ?? [],
                $validated['deductions'] ?? [],
            )
            : collect();
        $freshOffers = $offers->where('is_stale', false)->values();
        $calculated = (bool) ($validated['calculate'] ?? false);
        $bestOffer = $calculated && $freshOffers->count() >= 2
            ? $freshOffers->sortByDesc('net_income')->first()
            : null;

        return view('pages.sell-calculator', [
            'title' => __('farmer.calculator.title'),
            'location' => "M'lang, North Cotabato",
            'varieties' => $varieties,
            'selectedVariety' => $selectedVariety,
            'weightKg' => $weightKg,
            'offers' => $offers,
            'freshOfferCount' => $freshOffers->count(),
            'calculated' => $calculated,
            'bestOffer' => $bestOffer,
            'hasDemoData' => $offers->contains('is_demo', true),
        ]);
    }
}
