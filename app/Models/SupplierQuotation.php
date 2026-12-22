<?php

namespace App\Models;

use App\Enums\QuotationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierQuotation extends Model
{
    protected $fillable = [
        'supplier_rfq_id',
        'supplier_id',
        'quotation_no',
        'status',
        'total_amount',
        'remarks',
        'document_path',
        'document_original_name',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuotationStatus::class,
            'total_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
        ];
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(SupplierRfq::class, 'supplier_rfq_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierQuotationItem::class);
    }

    public function isSubmitted(): bool
    {
        return $this->status === QuotationStatus::Submitted;
    }

    public function isEditable(): bool
    {
        return ! $this->rfq->isOverdue();
    }

    public function recalculateTotal(): void
    {
        $this->total_amount = $this->items()->sum('total_price');
        $this->save();
    }
}
