<?php

namespace App\Models;

use App\Enums\CanvassRequestStatus;
use App\Enums\CanvassStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'item_id',
    'requested_by',
    'min_price',
    'quantity',
    'notes',
    'status',
    'closed_at',
])]
class CanvassRequest extends Model
{
    protected function casts(): array
    {
        return [
            'min_price' => 'float',
            'quantity' => 'float',
            'status' => CanvassRequestStatus::class,
            'closed_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * The head who asked for this item to be canvassed.
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function canvasses(): HasMany
    {
        return $this->hasMany(Canvass::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', CanvassRequestStatus::Open->value);
    }

    public function scopeClosed(Builder $query): Builder
    {
        return $query->where('status', CanvassRequestStatus::Closed->value);
    }

    public function isOpen(): bool
    {
        return $this->status === CanvassRequestStatus::Open;
    }

    public function isClosed(): bool
    {
        return $this->status === CanvassRequestStatus::Closed;
    }

    /**
     * True when the given price is at or below the head's target price.
     */
    public function meetsMinimum(float $price): bool
    {
        return $price <= $this->min_price;
    }

    /**
     * The cheapest canvass submitted against this request.
     */
    public function lowestSubmittedPrice(): ?float
    {
        $price = $this->canvasses->min(fn (Canvass $canvass) => $canvass->lowestPrice());

        return $price === null ? null : (float) $price;
    }

    /**
     * True when at least one approved canvass fulfils this request.
     */
    public function isFulfilled(): bool
    {
        return $this->canvasses->contains(
            fn (Canvass $canvass) => $canvass->status === CanvassStatus::Approved,
        );
    }
}
