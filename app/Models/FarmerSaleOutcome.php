<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'rice_variety_id',
    'market_source_id',
    'sold_on',
    'weight_kg',
    'price_per_kg',
    'transport_cost',
    'other_deductions',
    'net_income',
    'advice_action',
    'followed_advice',
    'notes',
])]
class FarmerSaleOutcome extends Model
{
    public const ADVICE_ACTIONS = [
        'Refresh Market Data',
        'Compare Sources First',
        'Collect More History',
        'Collect Comparable History',
        'Wait and Monitor',
        'Consider Selling Soon',
        'Compare Buyers First',
        'Collect More Data',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function variety(): BelongsTo
    {
        return $this->belongsTo(RiceVariety::class, 'rice_variety_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(MarketSource::class, 'market_source_id');
    }

    protected function casts(): array
    {
        return [
            'sold_on' => 'date',
            'weight_kg' => 'decimal:2',
            'price_per_kg' => 'decimal:2',
            'transport_cost' => 'decimal:2',
            'other_deductions' => 'decimal:2',
            'net_income' => 'decimal:2',
            'followed_advice' => 'boolean',
        ];
    }
}
