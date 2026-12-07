<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['abstract_id', 'supplier_id', 'award_amount', 'notes'])]
class SupplierAward extends Model
{
    protected function casts(): array
    {
        return ['award_amount' => 'decimal:2'];
    }

    public function abstract(): BelongsTo
    {
        return $this->belongsTo(AbstractOfCanvass::class, 'abstract_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierAwardItem::class);
    }
}
