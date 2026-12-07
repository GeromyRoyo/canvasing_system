<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['supplier_award_id', 'abstract_item_id', 'quantity', 'unit_price', 'total'])]
class SupplierAwardItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function award(): BelongsTo
    {
        return $this->belongsTo(SupplierAward::class, 'supplier_award_id');
    }

    public function abstractItem(): BelongsTo
    {
        return $this->belongsTo(AbstractItem::class);
    }
}
