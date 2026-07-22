<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'farmer_decision_id',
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
    'decision_was_saved_before_sale',
    'decision_attestation_version',
    'costs_confirmed',
    'actual_source_data_scope',
    'voided_at',
    'voided_by_user_id',
    'void_reason',
])]
class FarmerSaleOutcome extends Model
{
    public const PRE_SALE_ATTESTATION_VERSION = 'pre-sale-v1';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decision(): BelongsTo
    {
        return $this->belongsTo(FarmerDecision::class, 'farmer_decision_id');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by_user_id');
    }

    public function variety(): BelongsTo
    {
        return $this->belongsTo(RiceVariety::class, 'rice_variety_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(MarketSource::class, 'market_source_id');
    }

    public function scopeNotVoided(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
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
            'decision_was_saved_before_sale' => 'boolean',
            'costs_confirmed' => 'boolean',
            'voided_at' => 'datetime',
        ];
    }
}
