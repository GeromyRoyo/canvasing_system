<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'position',
        'phone',
        'role',
        'supplier_id',
        'is_active',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function canvassingRequests(): HasMany
    {
        return $this->hasMany(CanvassingRequest::class, 'requested_by');
    }

    public function selectionsMade(): HasMany
    {
        return $this->hasMany(CanvassingSelection::class, 'selected_by');
    }

    public function isEmployee(): bool
    {
        return $this->role === UserRole::Employee;
    }

    public function isHead(): bool
    {
        return $this->role === UserRole::Head;
    }

    public function isSupplier(): bool
    {
        return $this->role === UserRole::Supplier;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isInternal(): bool
    {
        return in_array($this->role, [UserRole::Employee, UserRole::Head, UserRole::Admin], true);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return strtoupper(implode('', array_map(
            fn (string $part) => mb_substr($part, 0, 1),
            array_slice($parts, 0, 2),
        )));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
