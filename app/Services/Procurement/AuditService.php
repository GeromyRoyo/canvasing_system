<?php

namespace App\Services\Procurement;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

class AuditService
{
    /**
     * Append-only audit entry for a meaningful procurement action.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(
        string $action,
        ?Model $model = null,
        array $before = [],
        array $after = [],
        ?string $transactionType = null,
        ?int $transactionId = null,
    ): AuditLog {
        $user = auth()->user();
        $roles = $user?->getRoleNames()->implode(', ');

        return AuditLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'System',
            'user_role' => $roles ?: $user?->role?->label(),
            'action' => $action,
            'auditable_type' => $model?->getMorphClass(),
            'auditable_id' => $model?->getKey(),
            'previous_values' => $before === [] ? null : $before,
            'new_values' => $after === [] ? null : $after,
            'transaction_type' => $transactionType,
            'transaction_id' => $transactionId,
            'created_at' => now(),
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}
