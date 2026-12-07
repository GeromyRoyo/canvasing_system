<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['canvass_id', 'store_id', 'price', 'distance_km', 'notes'])]
class CanvassSelection extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'distance_km' => 'float',
        ];
    }

    public function canvass(): BelongsTo
    {
        return $this->belongsTo(Canvass::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
