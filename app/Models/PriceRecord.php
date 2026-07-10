<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'rice_variety_id',
    'market_source_id',
    'price_per_kg',
    'recorded_on',
    'collection_method',
    'status',
    'reference_number',
    'notes',
    'encoded_by_user_id',
    'updated_by_user_id',
    'voided_at',
    'voided_by_user_id',
])]
class PriceRecord extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'published' => 'Published',
        'voided' => 'Voided',
    ];

    public const COLLECTION_METHODS = [
        'in_person' => 'In-person visit',
        'phone' => 'Phone verification',
        'official_bulletin' => 'Official bulletin',
    ];

    public function variety(): BelongsTo
    {
        return $this->belongsTo(RiceVariety::class, 'rice_variety_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(MarketSource::class, 'market_source_id');
    }

    public function encodedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'encoded_by_user_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by_user_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->whereNull('voided_at');
    }

    public function scopeNotVoided(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
    }

    protected function casts(): array
    {
        return [
            'price_per_kg' => 'decimal:2',
            'recorded_on' => 'date',
            'voided_at' => 'datetime',
        ];
    }
}
