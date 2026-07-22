<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'source_type',
    'barangay',
    'address',
    'contact_person',
    'contact_number',
    'is_active',
    'is_demo',
])]
class MarketSource extends Model
{
    public const TYPES = [
        'rice_mill' => 'Rice Mill',
        'buy_and_sell' => 'Buy-and-Sell / Trader',
        'retailer' => 'Retailer / Store',
        'government' => 'Government Bulletin',
    ];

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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }
}
