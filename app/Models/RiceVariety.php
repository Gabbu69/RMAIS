<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'category', 'maturity_days', 'is_active'])]
class RiceVariety extends Model
{
    public const CATEGORY_PALAY = 'palay';

    public const CATEGORY_MILLED_RICE = 'milled_rice';

    public function priceRecords(): HasMany
    {
        return $this->hasMany(PriceRecord::class);
    }

    public function saleOutcomes(): HasMany
    {
        return $this->hasMany(FarmerSaleOutcome::class);
    }

    public function farmerDecisions(): HasMany
    {
        return $this->hasMany(FarmerDecision::class);
    }

    public function farmerPlantings(): HasMany
    {
        return $this->hasMany(FarmerPlanting::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    protected function casts(): array
    {
        return [
            'maturity_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
