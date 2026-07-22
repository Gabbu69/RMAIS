<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'rice_variety_id',
    'market_source_id',
    'decided_at',
    'weight_kg',
    'price_per_kg',
    'transport_cost',
    'other_deductions',
    'estimated_net_income',
    'advice_action',
    'advice_code',
    'advice_confidence',
    'algorithm_version',
    'calculation_version',
    'data_scope',
    'evidence_date',
    'evidence_snapshot',
    'research_consent',
    'research_consent_version',
    'research_consented_at',
    'research_consent_withdrawn_at',
])]
class FarmerDecision extends Model
{
    public const RESEARCH_CONSENT_VERSION = 'decision-outcome-v1';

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

    public function saleOutcomes(): HasMany
    {
        return $this->hasMany(FarmerSaleOutcome::class);
    }

    public function activeSaleOutcomes(): HasMany
    {
        return $this->hasMany(FarmerSaleOutcome::class)->whereNull('voided_at');
    }

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
            'evidence_date' => 'date',
            'weight_kg' => 'decimal:2',
            'price_per_kg' => 'decimal:2',
            'transport_cost' => 'decimal:2',
            'other_deductions' => 'decimal:2',
            'estimated_net_income' => 'decimal:2',
            'evidence_snapshot' => 'array',
            'research_consent' => 'boolean',
            'research_consented_at' => 'datetime',
            'research_consent_withdrawn_at' => 'datetime',
        ];
    }
}
