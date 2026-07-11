<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'price_record_id',
    'actor_user_id',
    'action',
    'before_values',
    'after_values',
    'reason',
])]
class PriceRecordRevision extends Model
{
    public function priceRecord(): BelongsTo
    {
        return $this->belongsTo(PriceRecord::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    protected function casts(): array
    {
        return [
            'before_values' => 'array',
            'after_values' => 'array',
        ];
    }
}
