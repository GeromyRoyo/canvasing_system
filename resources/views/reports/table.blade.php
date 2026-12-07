@extends('layouts.app')

@section('title', $report['title'])

@section('actions')
    <a class="btn btn-outline" href="{{ route('reports.index') }}">&larr; All reports</a>
    <button class="btn btn-outline" type="button" onclick="window.print()">Print</button>
    <a class="btn btn-primary" href="{{ route('reports.pdf', ['type' => $type] + $filters) }}">Export PDF</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $report['title'] }}</h2>
            <p>{{ $label }} &middot; {{ config('canvass.org_name') }}</p>
        </div>
    </div>

    <div class="card" style="margin-bottom: 16px;">
        <form class="filter-bar" method="GET" action="{{ route('reports.show', $type) }}">
            <div class="field">
                <label for="from">From</label>
                <input class="input" type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="field">
                <label for="to">To</label>
                <input class="input" type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}">
            </div>

            @if ($type === 'purchase-requests')
                <div class="field">
                    <label for="status">Status</label>
                    <select class="select" id="status" name="status">
                        <option value="">All</option>
                        @foreach (App\Enums\PurchaseRequestStatus::options() as $value => $statusLabel)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($type === 'quotation-comparison')
                <div class="field">
                    <label for="rfq_id">RFQ</label>
                    <select class="select" id="rfq_id" name="rfq_id">
                        <option value="">All RFQs with quotes</option>
                        @foreach ($rfqs as $rfq)
                            <option value="{{ $rfq->id }}" @selected(($filters['rfq_id'] ?? 0) == $rfq->id)>{{ $rfq->number }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($type === 'audit-trail')
                <div class="field is-grow">
                    <label for="action">Action</label>
                    <input class="input" type="text" id="action" name="action" value="{{ $filters['action'] ?? '' }}"
                        placeholder="e.g. approval.approved">
                </div>
            @endif

            <button class="btn btn-dark" type="submit">Apply filters</button>
        </form>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $report['title'] }}</h2>
                <p>
                    @foreach ($report['meta'] as $key => $value)
                        {{ $key }}: {{ $value }}{{ $loop->last ? '' : ' · ' }}
                    @endforeach
                </p>
            </div>
        </div>

        @if (count($report['rows']) === 0)
            <div class="empty">
                <h3>No records found</h3>
                <p>Try widening the date range or removing filters.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            @foreach ($report['columns'] as $column)
                                <th>{{ $column['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['rows'] as $row)
                            <tr>
                                @foreach ($report['columns'] as $column)
                                    <td class="small">{{ $row[$column['key']] ?? '—' }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
