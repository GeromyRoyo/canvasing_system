<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'address', 'city', 'latitude', 'longitude', 'contact_number', 'is_active', 'is_featured'])]
class Store extends Model
{
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function prices(): HasMany
    {
        return $this->hasMany(StoreItemPrice::class);
    }

    public function selections(): HasMany
    {
        return $this->hasMany(CanvassSelection::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Single-line address used on store cards and printed sheets.
     */
    public function fullAddress(): string
    {
        return collect([$this->address, $this->city])
            ->filter()
            ->implode(', ');
    }
}
