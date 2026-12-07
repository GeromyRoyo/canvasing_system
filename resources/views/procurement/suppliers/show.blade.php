@extends('layouts.app')

@section('title', $supplier->displayName())

@section('actions')
    <a class="btn btn-outline" href="{{ route('suppliers.index') }}">&larr; All suppliers</a>
    @can('update', $supplier)
        <a class="btn btn-outline" href="{{ route('suppliers.edit', $supplier) }}">Edit</a>
    @endcan
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $supplier->displayName() }}</h2>
            <p>
                {{ $supplier->business_name }}
                @if ($supplier->registration_no) &middot; {{ $supplier->registration_no }} @endif
            </p>
        </div>

        <div class="row">
            <span class="badge {{ $supplier->accreditation_status->badgeClass() }}">
                {{ $supplier->accreditation_status->label() }}
            </span>
            <span class="badge {{ $supplier->status->badgeClass() }}">{{ $supplier->status->label() }}</span>
        </div>
    </div>

    <div class="split">
        <div class="stack">
            <div class="card">
                <div class="card-head"><h2>Supplier details</h2></div>
                <div class="card-body stack-sm small">
                    <div class="row-between"><span class="muted">Contact person</span><strong>{{ $supplier->contact_person ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">Email</span><strong>{{ $supplier->email ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">Phone</span><strong>{{ $supplier->phone ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">Address</span><strong>{{ $supplier->address ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">City / Province</span><strong>{{ trim(($supplier->city ?: '').', '.($supplier->province ?: ''), ', ') ?: '—' }}</strong></div>
                    @if ($supplier->accredited_at)
                        <div class="row-between"><span class="muted">Accredited on</span><strong>{{ $supplier->accredited_at->format('M d, Y') }}</strong></div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h2>Categories</h2></div>
                <div class="card-body">
                    <div class="item-meta">
                        @forelse ($supplier->categories as $category)
                            <span class="chip">{{ $category->name }}</span>
                        @empty
                            <span class="muted small">No categories assigned.</span>
                        @endforelse
                    </div>
                </div>
            </div>

            @if ($supplier->notes)
                <div class="card">
                    <div class="card-head"><h2>Notes</h2></div>
                    <div class="card-body small">{{ $supplier->notes }}</div>
                </div>
            @endif
        </div>

        <aside class="stack side-panel">
            <div class="card">
                <div class="card-head">
                    <h2>Documents</h2>
                    @can('accredit', $supplier)
                        <a class="btn btn-sm btn-outline" href="{{ route('suppliers.reviews') }}">Review queue</a>
                    @endcan
                </div>
                <div class="card-body">
                    @if ($supplier->documents->isEmpty())
                        <p class="muted small">No documents uploaded yet.</p>
                    @else
                        <div class="stack-sm small">
                            @foreach ($supplier->documents as $document)
                                <div class="supplier-doc-review">
                                    <div class="row-between">
                                        <span>
                                            <strong>{{ $document->type }}</strong><br>
                                            <a href="{{ route('suppliers.documents.download', $document) }}">{{ $document->original_name }}</a>
                                        </span>
                                        <span class="badge {{ $document->review_status->badgeClass() }}">
                                            {{ $document->review_status->label() }}
                                        </span>
                                    </div>

                                    @if ($document->reviewed_at)
                                        <p class="muted">
                                            {{ $document->reviewer?->name ?: 'System' }} &middot;
                                            {{ $document->reviewed_at->format('M d, Y h:i A') }}
                                            @if ($document->review_notes) — {{ $document->review_notes }} @endif
                                        </p>
                                    @endif

                                    @can('accredit', $supplier)
                                        <form method="POST" action="{{ route('suppliers.documents.review', $document) }}" class="stack-sm">
                                            @csrf
                                            <select class="select input-sm" name="review_status">
                                                @foreach (App\Enums\DocumentReviewStatus::cases() as $status)
                                                    <option value="{{ $status->value }}" @selected($document->review_status === $status)>
                                                        {{ $status->label() }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input class="input input-sm" type="text" name="review_notes"
                                                value="{{ $document->review_notes }}"
                                                placeholder="Review note (optional)">
                                            <button class="btn btn-sm btn-outline" type="submit">Save review</button>
                                        </form>
                                    @endcan

                                    @can('update', $supplier)
                                        <form method="POST" action="{{ route('suppliers.documents.destroy', $document) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-ghost" type="submit">Remove</button>
                                        </form>
                                    @endcan
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            @can('accredit', $supplier)
                <div class="card">
                    <div class="card-head"><h2>Accreditation decision</h2></div>
                    <div class="card-body stack-sm">
                        <form method="POST" action="{{ route('suppliers.accredit', $supplier) }}">
                            @csrf
                            <div class="field">
                                <label for="accreditation_status">Decision</label>
                                <select class="select" id="accreditation_status" name="accreditation_status">
                                    @foreach (App\Enums\AccreditationStatus::options() as $value => $label)
                                        <option value="{{ $value }}" @selected($supplier->accreditation_status->value === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="btn btn-primary" type="submit">Save decision</button>
                        </form>
                    </div>
                </div>
            @endcan

            @can('update', $supplier)
                <div class="card">
                    <div class="card-head"><h2>Supplier status</h2></div>
                    <div class="card-body stack-sm">
                        <form method="POST" action="{{ route('suppliers.status', $supplier) }}">
                            @csrf
                            <div class="field">
                                <label for="status">Status</label>
                                <select class="select" id="status" name="status">
                                    @foreach (App\Enums\SupplierStatus::options() as $value => $label)
                                        <option value="{{ $value }}" @selected($supplier->status->value === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="btn btn-outline" type="submit">Save status</button>
                        </form>
                    </div>
                </div>

                <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}"
                    onsubmit="return confirm('Remove this supplier and its documents?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-ghost" type="submit">Remove supplier</button>
                </form>
            @endcan
        </aside>
    </div>
@endsection
