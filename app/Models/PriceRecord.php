<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'rice_variety_id',
    'market_source_id',
    'price_per_kg',
    'recorded_on',
    'collection_method',
    'status',
    'verification_status',
    'verified_by_user_id',
    'verified_at',
    'verification_note',
    'reference_number',
    'notes',
    'encoded_by_user_id',
    'updated_by_user_id',
    'voided_at',
    'voided_by_user_id',
    'void_reason',
])]
class PriceRecord extends Model
{
    public const VERIFICATION_STATUSES = [
        'pending' => 'Awaiting verification',
        'approved' => 'Verified',
        'rejected' => 'Rejected',
    ];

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

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PriceRecordRevision::class)->latest();
    }

    public static function observationKey(int $varietyId, int $sourceId, mixed $recordedOn): string
    {
        return $varietyId.':'.$sourceId.':'.Carbon::parse($recordedOn)->format('Y-m-d');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return collect([
            'rice_variety_id',
            'market_source_id',
            'price_per_kg',
            'recorded_on',
            'collection_method',
            'status',
            'verification_status',
            'verified_by_user_id',
            'verified_at',
            'verification_note',
            'reference_number',
            'notes',
            'encoded_by_user_id',
            'updated_by_user_id',
            'voided_at',
            'voided_by_user_id',
            'void_reason',
        ])->mapWithKeys(fn (string $attribute) => [$attribute => $this->getRawOriginal($attribute) ?? $this->getAttribute($attribute)])
            ->all();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->where('verification_status', 'approved')
            ->whereNotNull('verified_by_user_id')
            ->whereNotNull('verified_at')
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
            'verified_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PriceRecord $record): void {
            $record->active_observation_key = $record->voided_at !== null || $record->status === 'voided'
                ? null
                : self::observationKey(
                    (int) $record->rice_variety_id,
                    (int) $record->market_source_id,
                    $record->recorded_on,
                );
        });
    }
}
