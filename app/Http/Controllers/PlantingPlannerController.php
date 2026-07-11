<?php

namespace App\Http\Controllers;

use App\Models\RiceVariety;
use App\Services\MarketIntelligenceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlantingPlannerController extends Controller
{
    public function __invoke(Request $request, MarketIntelligenceService $intelligence): View
    {
        $varieties = RiceVariety::query()
            ->active()
            ->where('category', RiceVariety::CATEGORY_PALAY)
            ->whereNotNull('maturity_days')
            ->orderBy('name')
            ->get();

        if ($varieties->isEmpty()) {
            return view('pages.planting-planner', [
                'title' => 'Planting Planner',
                'location' => "M'lang, North Cotabato",
                'varieties' => $varieties,
                'selectedVariety' => null,
                'plantingDate' => now()->startOfDay(),
                'result' => null,
                'priceContext' => null,
            ]);
        }

        $validated = validator([
            'rice_variety_id' => $request->query('rice_variety_id', $varieties->first()?->id),
            'planting_date' => $request->query('planting_date', now()->toDateString()),
        ], [
            'rice_variety_id' => ['required', 'integer', Rule::in($varieties->pluck('id')->all())],
            'planting_date' => [
                'required',
                'date',
                'after_or_equal:'.now()->subYear()->toDateString(),
                'before_or_equal:'.now()->addYear()->toDateString(),
            ],
        ])->validate();

        $selectedVariety = $varieties->firstWhere('id', (int) $validated['rice_variety_id'])
            ?? $varieties->first();
        $plantingDate = Carbon::parse($validated['planting_date'])->startOfDay();
        $result = null;
        $priceContext = null;

        if ($selectedVariety !== null) {
            $estimatedHarvest = $plantingDate->copy()->addDays($selectedVariety->maturity_days);
            $result = [
                'planting_date' => $plantingDate,
                'estimated_harvest' => $estimatedHarvest,
                'window_start' => $estimatedHarvest->copy()->subDays(7),
                'window_end' => $estimatedHarvest->copy()->addDays(7),
                'maturity_days' => $selectedVariety->maturity_days,
            ];
            $priceContext = $intelligence->summaryFor($selectedVariety);
        }

        return view('pages.planting-planner', [
            'title' => 'Planting Planner',
            'location' => "M'lang, North Cotabato",
            'varieties' => $varieties,
            'selectedVariety' => $selectedVariety,
            'plantingDate' => $plantingDate,
            'result' => $result,
            'priceContext' => $priceContext,
        ]);
    }
}
