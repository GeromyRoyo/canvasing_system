<?php

namespace App\Models;

use App\Enums\RfqSupplierStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['rfq_id', 'supplier_id', 'status', 'sent_at'])]
class RfqSupplier extends Model
{
    protected $table = 'rfq_suppliers';

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'status' => RfqSupplierStatus::class,
        ];
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function quotation(): HasOne
    {
        return $this->hasOne(Quotation::class, 'supplier_id', 'supplier_id')
            ->where('rfq_id', $this->rfq_id);
    }
}
