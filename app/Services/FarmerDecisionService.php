<?php

namespace App\Services;

use App\Models\PriceRecord;
use App\Models\RiceVariety;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FarmerDecisionService
{
    public const ALGORITHM_VERSION = 'buyer-net-v1';

    public const FRESH_AFTER_DAYS = 14;

    public const MAX_MARKET_HISTORY_DAYS = 120;

    /**
     * @param  array<int|string, mixed>  $transportCosts
     * @param  array<int|string, mixed>  $deductionCosts
     * @return Collection<int, array<string, mixed>>
     */
    public function buyerOffers(
        RiceVariety $variety,
        float $weightKg,
        array $transportCosts = [],
        array $deductionCosts = [],
    ): Collection {
        $baseQuery = PriceRecord::query()
            ->published()
            ->where('rice_variety_id', $variety->id)
            ->whereDate('recorded_on', '>=', now()->subDays(self::MAX_MARKET_HISTORY_DAYS))
            ->whereHas('source', fn (Builder $query) => $query
                ->active()
                ->whereIn('source_type', ['rice_mill', 'buy_and_sell']));

        $hasRealData = (clone $baseQuery)
            ->whereHas('source', fn (Builder $query) => $query->where('is_demo', false))
            ->exists();

        return $baseQuery
            ->whereHas('source', fn (Builder $query) => $query->where('is_demo', ! $hasRealData))
            ->with('source')
            ->orderByDesc('recorded_on')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->unique('market_source_id')
            ->map(function (PriceRecord $record) use ($weightKg, $transportCosts, $deductionCosts): array {
                $sourceId = (int) $record->market_source_id;
                $transport = $this->safeCost($transportCosts[$sourceId] ?? 0);
                $deductions = $this->safeCost($deductionCosts[$sourceId] ?? 0);
                $gross = round((float) $record->price_per_kg * $weightKg, 2);
                $net = round($gross - $transport - $deductions, 2);
                $freshnessDays = (int) floor($record->recorded_on->diffInDays(now()->startOfDay(), true));

                return [
                    'price_record_id' => $record->id,
                    'source_id' => $sourceId,
                    'source_name' => $record->source->name,
                    'barangay' => $record->source->barangay,
                    'contact_number' => $record->source->contact_number,
                    'price_per_kg' => (float) $record->price_per_kg,
                    'recorded_on' => $record->recorded_on,
                    'freshness_days' => $freshnessDays,
                    'is_stale' => $freshnessDays > self::FRESH_AFTER_DAYS,
                    'is_demo' => (bool) $record->source->is_demo,
                    'collection_method' => $record->collection_method,
                    'verification_status' => $record->verification_status,
                    'verified_by_user_id' => $record->verified_by_user_id,
                    'verified_at' => $record->verified_at,
                    'reference_number' => $record->reference_number,
                    'price_record_updated_at' => $record->updated_at,
                    'transport_cost' => $transport,
                    'deductions' => $deductions,
                    'gross_income' => $gross,
                    'net_income' => $net,
                    'net_per_kg' => $weightKg > 0 ? round($net / $weightKg, 2) : 0,
                ];
            })
            ->sortByDesc('net_income')
            ->values();
    }

    private function safeCost(mixed $cost): float
    {
        return round(min(1_000_000, max(0, (float) $cost)), 2);
    }
}
