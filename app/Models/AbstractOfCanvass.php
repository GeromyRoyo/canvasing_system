<?php

namespace App\Models;

use App\Enums\AbstractStatus;
use App\Enums\AwardType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'number', 'rfq_id', 'prepared_by', 'status', 'award_type',
    'recommendation', 'justification', 'total_amount', 'submitted_at',
])]
class AbstractOfCanvass extends Model
{
    protected $table = 'abstracts_of_canvass';

    protected function casts(): array
    {
        return [
            'status' => AbstractStatus::class,
            'award_type' => AwardType::class,
            'total_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
        ];
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function preparedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AbstractItem::class, 'abstract_id');
    }

    public function awards(): HasMany
    {
        return $this->hasMany(SupplierAward::class, 'abstract_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'abstract_id');
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(ApprovalRecord::class, 'approvable');
    }
}
