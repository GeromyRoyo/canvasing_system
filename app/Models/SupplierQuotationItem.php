<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierQuotationItem extends Model
{
    protected $fillable = [
        'supplier_quotation_id',
        'canvassing_request_item_id',
        'supplier_product_id',
        'is_alternative',
        'product_name',
        'category',
        'description',
        'brand',
        'model',
        'unit_price',
        'available_quantity',
        'delivery_time',
        'specifications',
        'remarks',
        'total_price',
    ];

    protected function casts(): array
    {
        return [
            'is_alternative' => 'boolean',
            'unit_price' => 'decimal:2',
            'available_quantity' => 'decimal:2',
            'total_price' => 'decimal:2',
        ];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(SupplierQuotation::class, 'supplier_quotation_id');
    }

    public function requestItem(): BelongsTo
    {
        return $this->belongsTo(CanvassingRequestItem::class, 'canvassing_request_item_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(SupplierProduct::class, 'supplier_product_id');
    }

    public function isAvailable(): bool
    {
        return (float) $this->available_quantity > 0
            && (float) $this->available_quantity >= (float) $this->requestItem->quantity;
    }

    public function availabilityLabel(): string
    {
        if ((float) $this->available_quantity <= 0) {
            return 'Not available';
        }

        if (! $this->isAvailable()) {
            return 'Only '.rtrim(rtrim(number_format((float) $this->available_quantity, 2, '.', ','), '0'), '.').' available';
        }

        return 'Available ('.$this->requestItem->quantityLabel().' '.$this->requestItem->unit.')';
    }
}
