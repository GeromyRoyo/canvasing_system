@php
    $statusEnum = $status instanceof \App\Enums\CanvassingStatus
        ? $status
        : \App\Enums\CanvassingStatus::from($status);
@endphp
<span class="badge {{ $statusEnum->badgeClass() }}">{{ $statusEnum->label() }}</span>
