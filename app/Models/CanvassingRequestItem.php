<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CanvassingRequestItem extends Model
{
    protected $fillable = [
        'canvassing_request_id',
        'name',
        'description',
        'category',
        'quantity',
        'unit',
        'specifications',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(CanvassingRequest::class, 'canvassing_request_id');
    }

    public function quotationItems(): HasMany
    {
        return $this->hasMany(SupplierQuotationItem::class);
    }

    public function selection(): HasOne
    {
        return $this->hasOne(CanvassingSelection::class);
    }

    public function quantityLabel(): string
    {
        return rtrim(rtrim(number_format((float) $this->quantity, 2, '.', ','), '0'), '.');
    }
}
