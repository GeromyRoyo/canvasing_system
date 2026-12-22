<?php

namespace App\Models;

use App\Enums\RfqStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SupplierRfq extends Model
{
    protected $fillable = [
        'canvassing_request_id',
        'supplier_id',
        'rfq_no',
        'sent_at',
        'deadline',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'deadline' => 'date',
            'status' => RfqStatus::class,
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(CanvassingRequest::class, 'canvassing_request_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function quotation(): HasOne
    {
        return $this->hasOne(SupplierQuotation::class);
    }

    public function isOverdue(): bool
    {
        return $this->deadline->copy()->endOfDay()->isPast();
    }

    public function scopeForSupplier(Builder $query, Supplier $supplier): Builder
    {
        return $query->where('supplier_id', $supplier->id);
    }

    public function scopeSent(Builder $query): Builder
    {
        return $query->whereNotNull('sent_at');
    }
}
