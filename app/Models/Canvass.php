<?php

namespace App\Models;

use App\Enums\CanvassStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'reference_no',
    'user_id',
    'item_id',
    'canvass_request_id',
    'quantity',
    'status',
    'location_label',
    'latitude',
    'longitude',
    'notes',
    'head_remarks',
    'approved_by',
    'submitted_at',
    'approved_at',
])]
class Canvass extends Model
{
    protected $table = 'canvasses';

    protected function casts(): array
    {
        return [
            'status' => CanvassStatus::class,
            'quantity' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * The head request this canvass was submitted against, if any.
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(CanvassRequest::class, 'canvass_request_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function selections(): HasMany
    {
        return $this->hasMany(CanvassSelection::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(CanvassFile::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(CanvassApproval::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', CanvassStatus::Submitted->value);
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function isPending(): bool
    {
        return $this->status->isPending();
    }

    public function isApproved(): bool
    {
        return $this->status->isApproved();
    }

    public function isRejected(): bool
    {
        return $this->status->isRejected();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    public function lowestPrice(): float
    {
        return (float) $this->selections->min('price');
    }

    public function highestPrice(): float
    {
        return (float) $this->selections->max('price');
    }

    public function averagePrice(): float
    {
        return round((float) $this->selections->avg('price'), 2);
    }

    /**
     * Difference between the most expensive and cheapest option, multiplied
     * by the requested quantity.
     */
    public function potentialSavings(): float
    {
        return round(($this->highestPrice() - $this->lowestPrice()) * $this->quantity, 2);
    }

    /**
     * The most recently generated PDF snapshot.
     */
    public function latestFile(): ?CanvassFile
    {
        if ($this->relationLoaded('files')) {
            return $this->files->sortByDesc('version')->first();
        }

        return $this->files()->orderByDesc('version')->first();
    }
}
