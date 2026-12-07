<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'abstract_id', 'rfq_item_id', 'selected_quotation_item_id',
    'lowest_price', 'lowest_compliant_price', 'remarks',
])]
class AbstractItem extends Model
{
    protected function casts(): array
    {
        return [
            'lowest_price' => 'decimal:2',
            'lowest_compliant_price' => 'decimal:2',
        ];
    }

    public function abstract(): BelongsTo
    {
        return $this->belongsTo(AbstractOfCanvass::class, 'abstract_id');
    }

    public function rfqItem(): BelongsTo
    {
        return $this->belongsTo(RfqItem::class);
    }

    public function selectedQuotationItem(): BelongsTo
    {
        return $this->belongsTo(QuotationItem::class, 'selected_quotation_item_id');
    }
}
