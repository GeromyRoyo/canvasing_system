@extends('layouts.app')

@section('title', 'Canvass')

@section('actions')
    <a class="btn btn-outline" href="{{ route('canvassing.index') }}">Canvassing Requests</a>
    @if (auth()->user()->isEmployee() || auth()->user()->isAdmin())
        <a class="btn btn-primary" href="{{ route('canvassing.create') }}">New canvassing request</a>
    @endif
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>Canvass quotations</h2>
            <p>When all 3 suppliers have submitted their quotations, the request is ready here. Open it, choose the lowest price per item across the 3 suppliers, and submit — the selected total sums automatically as you choose.</p>
        </div>
    </div>

    @if ($readyCount > 0)
        <div class="alert alert-success">
            <div>
                <strong>Ready to canvass:</strong>
                {{ $readyCount }} request{{ $readyCount === 1 ? '' : 's' }} {{ $readyCount === 1 ? 'has' : 'have' }} quotations from all 3 suppliers.
                You can now canvass on the 3 suppliers below and choose the lowest price per item.
            </div>
        </div>
    @else
        <div class="alert alert-info">
            <div>No request is ready yet. Once every invited supplier submits their quotation, the request will appear here marked <strong>Ready</strong> and you will be notified on your Dashboard and in the Canvass menu.</div>
        </div>
    @endif

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Requests sent to suppliers</h2>
                <p>{{ $rows->count() }} request{{ $rows->count() === 1 ? '' : 's' }} in canvassing</p>
            </div>
            <span class="badge badge-approved">{{ $readyCount }} ready to canvass</span>
        </div>

        @if ($rows->isEmpty())
            <div class="empty">
                <h3>Nothing to canvass yet</h3>
                <p>Create or open a canvassing request and send it to 3 suppliers. When they submit their quotations, it will appear here ready for canvassing.</p>
                @if (auth()->user()->isEmployee() || auth()->user()->isAdmin())
                    <a class="btn btn-primary" href="{{ route('canvassing.create') }}">Create a canvassing request</a>
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Purpose</th>
                            <th>Items</th>
                            <th class="right">Budget</th>
                            <th>Suppliers submitted</th>
                            <th>Status</th>
                            <th class="right">Selected total</th>
                            <th class="right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php($canvassingRequest = $row['request'])
                            <tr>
                                <td class="mono nowrap">{{ $canvassingRequest->reference_no }}</td>
                                <td style="max-width:280px;">{{ \Illuminate\Support\Str::limit($canvassingRequest->purpose, 80) }}</td>
                                <td class="nowrap">{{ $canvassingRequest->items->count() }} {{ \Illuminate\Support\Str::plural('item', $canvassingRequest->items->count()) }}</td>
                                <td class="right price-cell">{{ $canvassingRequest->requesting_budget !== null ? \App\Support\Money::format($canvassingRequest->requesting_budget) : '—' }}</td>
                                <td class="nowrap">
                                    @if ($row['rfqCount'] === 0)
                                        <span class="badge badge-neutral">Not sent</span>
                                    @elseif ($row['ready'])
                                        <span class="badge badge-approved">Ready · {{ $row['submitted'] }}/{{ $row['rfqCount'] }} in</span>
                                    @else
                                        <span class="badge badge-neutral">Waiting · {{ $row['submitted'] }}/{{ $row['rfqCount'] }} in</span>
                                    @endif
                                </td>
                                <td>@include('partials.status-badge', ['status' => $canvassingRequest->status])</td>
                                <td class="right price-cell">
                                    {{ \App\Support\Money::format($row['selectedTotal']) }}
                                    <div class="small muted">{{ $row['selectedCount'] }}/{{ $canvassingRequest->items->count() }} selected</div>
                                </td>
                                <td class="right">
                                    <div class="table-actions">
                                        @if ($row['selectedCount'] > 0)
                                            <a class="btn btn-sm btn-outline" href="{{ route('canvassing.report', $canvassingRequest) }}">Report / Form</a>
                                        @endif
                                        <a class="btn btn-sm {{ $row['ready'] ? 'btn-primary' : 'btn-outline' }}" href="{{ route('canvassing.comparison', $canvassingRequest) }}">
                                            {{ $row['ready'] ? 'Canvass now' : 'View canvass' }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif>
    </section>
@endsection
