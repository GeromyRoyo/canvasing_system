<?php

namespace App\Models;

use App\Enums\PurchaseRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'number', 'department_id', 'requestor_id', 'budget_id', 'required_date',
    'purpose', 'justification', 'status', 'estimated_total', 'submitted_at',
])]
class PurchaseRequest extends Model
{
    protected function casts(): array
    {
        return [
            'required_date' => 'date',
            'estimated_total' => 'decimal:2',
            'status' => PurchaseRequestStatus::class,
            'submitted_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function requestor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requestor_id');
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    public function rfqs(): HasMany
    {
        return $this->hasMany(Rfq::class);
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(ApprovalRecord::class, 'approvable');
    }
}
