<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'is_active', 'created_by', 'department_id', 'supplier_id', 'position'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Canvasses submitted by this user (members).
     */
    public function canvasses(): HasMany
    {
        return $this->hasMany(Canvass::class);
    }

    /**
     * Approval decisions made by this user (heads).
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(CanvassApproval::class, 'head_id');
    }

    /**
     * Item requests this head has asked members to canvass.
     */
    public function canvassRequests(): HasMany
    {
        return $this->hasMany(CanvassRequest::class, 'requested_by');
    }

    /**
     * Accounts this head has created.
     */
    public function createdUsers(): HasMany
    {
        return $this->hasMany(self::class, 'created_by');
    }

    /**
     * The head that created this account.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class, 'requestor_id');
    }

    public function handledRfqs(): HasMany
    {
        return $this->hasMany(Rfq::class, 'buyer_id');
    }

    public function submittedQuotations(): HasMany
    {
        return $this->hasMany(Quotation::class, 'submitted_by');
    }

    public function preparedAbstracts(): HasMany
    {
        return $this->hasMany(AbstractOfCanvass::class, 'prepared_by');
    }

    public function approvalRecords(): HasMany
    {
        return $this->hasMany(ApprovalRecord::class, 'approver_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'created_by');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isHead(): bool
    {
        return $this->role === UserRole::Head;
    }

    public function isMember(): bool
    {
        return $this->role === UserRole::Member;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeMembers(Builder $query): Builder
    {
        return $query->where('role', UserRole::Member->value);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return strtoupper(implode('', array_map(
            fn (string $part) => mb_substr($part, 0, 1),
            array_slice($parts, 0, 2),
        )));
    }
}
