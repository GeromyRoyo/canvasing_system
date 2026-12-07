<?php

namespace App\Models;

use App\Enums\AccreditationStatus;
use App\Enums\SupplierStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'business_name', 'trade_name', 'registration_no', 'contact_person',
    'email', 'phone', 'address', 'city', 'province',
    'accreditation_status', 'status', 'accredited_at', 'notes',
])]
class Supplier extends Model
{
    protected function casts(): array
    {
        return [
            'accredited_at' => 'date',
            'accreditation_status' => AccreditationStatus::class,
            'status' => SupplierStatus::class,
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', SupplierStatus::Active);
    }

    public function scopeAccredited(Builder $query): Builder
    {
        return $query->where('accreditation_status', AccreditationStatus::Accredited);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), function (Builder $query) use ($term) {
            $like = '%'.trim((string) $term).'%';

            $query->where(function (Builder $query) use ($like) {
                $query->where('business_name', 'like', $like)
                    ->orWhere('trade_name', 'like', $like)
                    ->orWhere('registration_no', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('city', 'like', $like);
            });
        });
    }

    public function displayName(): string
    {
        return $this->trade_name ?: $this->business_name;
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(SupplierCategory::class, 'supplier_category_supplier');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(SupplierDocument::class);
    }

    public function rfqInvitations(): HasMany
    {
        return $this->hasMany(RfqSupplier::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function awards(): HasMany
    {
        return $this->hasMany(SupplierAward::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
