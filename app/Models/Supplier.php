<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Supplier extends Model
{
    protected $fillable = [
        'code',
        'name',
        'contact_person',
        'email',
        'phone',
        'address',
        'city',
        'province',
        'categories',
        'status',
        'is_demo',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(SupplierProduct::class);
    }

    public function rfqs(): HasMany
    {
        return $this->hasMany(SupplierRfq::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(SupplierQuotation::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function ensureCategoryListed(?string $category): void
    {
        $category = trim((string) $category);

        if ($category === '') {
            return;
        }

        $categories = $this->categoryList();
        $exists = collect($categories)
            ->contains(fn (string $existing) => mb_strtolower($existing) === mb_strtolower($category));

        if (! $exists) {
            $categories[] = $category;
            $this->update(['categories' => implode(', ', $categories)]);
        }
    }

    public function categoryList(): array
    {
        return collect(explode(',', (string) $this->categories))
            ->map(fn (string $category) => trim($category))
            ->filter()
            ->values()
            ->all();
    }

    public function effectiveCategories(): array
    {
        $products = $this->relationLoaded('products')
            ? $this->products->where('is_active', true)
            : $this->products()->where('is_active', true)->get(['category', 'is_active']);

        return collect($this->categoryList())
            ->merge($products->pluck('category'))
            ->map(fn (?string $category) => trim((string) $category))
            ->filter()
            ->unique(fn (string $category) => mb_strtolower($category))
            ->values()
            ->all();
    }

    public function supportsCategory(string $category): bool
    {
        $needle = mb_strtolower(trim($category));

        if ($needle === '') {
            return true;
        }

        return collect($this->effectiveCategories())
            ->map(fn (string $cat) => mb_strtolower($cat))
            ->contains($needle);
    }

    public function matchedItemsFor(CanvassingRequest $canvassingRequest)
    {
        $items = $canvassingRequest->relationLoaded('items')
            ? $canvassingRequest->items
            : $canvassingRequest->items()->get();

        return $items
            ->filter(fn (CanvassingRequestItem $item) => $this->supportsCategory((string) $item->category))
            ->values();
    }

    public function isAlignedWithRequest(CanvassingRequest $canvassingRequest): bool
    {
        return $this->matchedItemsFor($canvassingRequest)->isNotEmpty();
    }

    public function fullAddress(): string
    {
        return trim(implode(', ', array_filter([$this->address, $this->city, $this->province])));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}
