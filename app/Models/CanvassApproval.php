<?php

namespace App\Models;

use App\Enums\ApprovalAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['canvass_id', 'head_id', 'action', 'remarks'])]
class CanvassApproval extends Model
{
    protected function casts(): array
    {
        return [
            'action' => ApprovalAction::class,
        ];
    }

    public function canvass(): BelongsTo
    {
        return $this->belongsTo(Canvass::class);
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_id');
    }
}
