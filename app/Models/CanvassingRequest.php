<?php

namespace App\Models;

use App\Enums\CanvassingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class CanvassingRequest extends Model
{
    protected $fillable = [
        'reference_no',
        'requested_by',
        'purpose',
        'requesting_budget',
        'status',
        'quotation_deadline',
        'submitted_at',
        'sent_at',
        'quotations_received_at',
        'report_no',
        'report_generated_at',
        'report_submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CanvassingStatus::class,
            'requesting_budget' => 'decimal:2',
            'quotation_deadline' => 'date',
            'submitted_at' => 'datetime',
            'sent_at' => 'datetime',
            'quotations_received_at' => 'datetime',
            'report_generated_at' => 'datetime',
            'report_submitted_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CanvassingRequestItem::class);
    }

    public function rfqs(): HasMany
    {
        return $this->hasMany(SupplierRfq::class);
    }

    public function quotations(): HasManyThrough
    {
        return $this->hasManyThrough(
            SupplierQuotation::class,
            SupplierRfq::class,
            'canvassing_request_id',
            'supplier_rfq_id',
        );
    }

    public function selections(): HasMany
    {
        return $this->hasMany(CanvassingSelection::class);
    }

    public function isProcessed(): bool
    {
        return $this->status === CanvassingStatus::Processed;
    }

    public function isCompleted(): bool
    {
        return $this->status === CanvassingStatus::Completed;
    }

    public function canSelectSuppliers(): bool
    {
        if ($this->isCompleted()) {
            return false;
        }

        if ($this->isProcessed()) {
            return true;
        }

        return ! $this->quotations()->exists() && ! $this->selections()->exists();
    }

    public function canBeEditedBy(User $user): bool
    {
        return $this->isProcessed()
            && ! $this->rfqs()->exists()
            && ($user->isAdmin() || $this->requested_by === $user->id);
    }

    public function canBeViewedBy(User $user): bool
    {
        return $user->isHead() || $user->isAdmin() || $this->requested_by === $user->id;
    }

    public function totalEstimated(): float
    {
        return (float) $this->selections->sum('total_price');
    }

    public function hasSelections(): bool
    {
        return $this->selections()->exists();
    }

    public function allItemsSelected(): bool
    {
        return $this->items()->count() > 0
            && $this->selections()->count() === $this->items()->count();
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $user->isInternal() && ! $user->isEmployee()
            ? $query
            : $query->where('requested_by', $user->id);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', CanvassingStatus::inProgressValues());
    }
}
