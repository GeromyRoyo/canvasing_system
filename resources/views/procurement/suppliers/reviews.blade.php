@extends('layouts.app')

@section('title', 'Document reviews')

@section('actions')
    <a class="btn btn-outline" href="{{ route('suppliers.index') }}">&larr; All suppliers</a>
@endsection

@section('content')
    <div class="section-title">
        <div>
            <h2>Supplier document reviews</h2>
            <p class="muted small">Verify business permits, accreditation and available stock-item lists.</p>
        </div>

        <form class="row" method="GET" action="{{ route('suppliers.reviews') }}">
            <select class="select input-sm" name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach (App\Enums\DocumentReviewStatus::options() as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-sm btn-dark" type="submit">Filter</button></noscript>
        </form>
    </div>

    <div class="card">
        @if ($documents->isEmpty())
            <div class="empty">
                <h3>No documents found</h3>
                <p>Uploaded supplier documents will appear here for review.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Supplier</th>
                            <th>Document</th>
                            <th>Type</th>
                            <th>Uploaded</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($documents as $document)
                            <tr>
                                <td><strong>{{ $document->supplier->business_name }}</strong></td>
                                <td class="small">
                                    <a href="{{ route('suppliers.documents.download', $document) }}">{{ $document->original_name }}</a>
                                </td>
                                <td class="small">{{ $document->type }}</td>
                                <td class="small muted">{{ $document->created_at->format('M d, Y') }}</td>
                                <td>
                                    <span class="badge {{ $document->review_status->badgeClass() }}">
                                        {{ $document->review_status->label() }}
                                    </span>
                                </td>
                                <td class="small">
                                    <a href="{{ route('suppliers.show', $document->supplier_id) }}">Review</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $documents])
        @endif
    </div>
@endsection
