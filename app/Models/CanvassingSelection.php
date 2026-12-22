<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CanvassingSelection extends Model
{
    protected $fillable = [
        'canvassing_request_id',
        'canvassing_request_item_id',
        'supplier_id',
        'supplier_quotation_item_id',
        'unit_price',
        'total_price',
        'is_lowest',
        'selection_reason',
        'selected_by',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
            'is_lowest' => 'boolean',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(CanvassingRequest::class, 'canvassing_request_id');
    }

    public function requestItem(): BelongsTo
    {
        return $this->belongsTo(CanvassingRequestItem::class, 'canvassing_request_item_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function quotationItem(): BelongsTo
    {
        return $this->belongsTo(SupplierQuotationItem::class, 'supplier_quotation_item_id');
    }

    public function selectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'selected_by');
    }
}
