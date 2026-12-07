<?php

namespace App\Models;

use App\Enums\ApprovalDecision;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'approvable_type', 'approvable_id', 'approval_step_id', 'approver_id',
    'decision', 'comments', 'acted_at',
])]
class ApprovalRecord extends Model
{
    protected function casts(): array
    {
        return [
            'acted_at' => 'datetime',
            'decision' => ApprovalDecision::class,
        ];
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(ApprovalStep::class, 'approval_step_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
