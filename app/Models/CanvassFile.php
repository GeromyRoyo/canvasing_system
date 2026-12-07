<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'canvass_id',
    'version',
    'disk',
    'path',
    'original_name',
    'mime_type',
    'size',
    'generated_at',
    'generated_by',
])]
class CanvassFile extends Model
{
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'size' => 'integer',
            'generated_at' => 'datetime',
        ];
    }

    public function canvass(): BelongsTo
    {
        return $this->belongsTo(Canvass::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function existsOnDisk(): bool
    {
        return Storage::disk($this->disk)->exists($this->path);
    }

    public function humanSize(): string
    {
        $bytes = $this->size;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        return number_format(max($bytes, 0) / 1024, 0).' KB';
    }
}
