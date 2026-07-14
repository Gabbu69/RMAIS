<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'rice_variety_id',
    'farm_name',
    'barangay',
    'planting_date',
    'estimated_harvest',
    'window_start',
    'window_end',
    'notes',
])]
class FarmerPlanting extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function variety(): BelongsTo
    {
        return $this->belongsTo(RiceVariety::class, 'rice_variety_id');
    }

    protected function casts(): array
    {
        return [
            'planting_date' => 'date',
            'estimated_harvest' => 'date',
            'window_start' => 'date',
            'window_end' => 'date',
        ];
    }
}
