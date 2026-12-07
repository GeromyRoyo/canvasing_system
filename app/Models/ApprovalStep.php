<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'approval_workflow_id', 'step_order', 'label', 'role',
    'approver_user_id', 'is_active',
])]
class ApprovalStep extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'step_order' => 'integer',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflow::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(ApprovalRecord::class);
    }
}
