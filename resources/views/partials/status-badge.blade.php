@php
    $statusValue = $status instanceof \App\Enums\CanvassStatus ? $status->value : $status;
    $statusLabel = $status instanceof \App\Enums\CanvassStatus ? $status->label() : ucfirst((string) $status);
@endphp

<span class="badge badge-{{ $statusValue }}">{{ $statusLabel }}</span>
