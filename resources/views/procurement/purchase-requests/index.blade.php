@extends('layouts.app')

@section('title', 'Purchase requests')

@section('actions')
    @can('create', App\Models\PurchaseRequest::class)
        <a class="btn btn-primary" href="{{ route('purchase-requests.create') }}">New purchase request</a>
    @endcan
@endsection

@section('content')
    <div class="section-title">
        <div>
            <h2>Purchase requests</h2>
            <p class="muted small">Track requests from draft through approval and canvassing.</p>
        </div>

        <form class="row" method="GET" action="{{ route('purchase-requests.index') }}">
            <select class="select input-sm" name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach (App\Enums\PurchaseRequestStatus::options() as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-sm btn-dark" type="submit">Filter</button></noscript>
        </form>
    </div>

    <div class="card">
        @if ($requests->isEmpty())
            <div class="empty">
                <h3>No purchase requests found</h3>
                <p>Create a request to start the procurement process.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>PR number</th>
                            <th>Purpose</th>
                            <th>Department</th>
                            <th>Items</th>
                            <th>Estimated total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($requests as $request)
                            <tr>
                                <td><strong>{{ $request->number }}</strong></td>
                                <td>
                                    <div class="cell-main">
                                        <strong>{{ $request->purpose }}</strong>
                                        <span class="muted small">{{ $request->requestor->name }}</span>
                                    </div>
                                </td>
                                <td class="small muted">{{ $request->department->name }}</td>
                                <td>{{ $request->items->count() }}</td>
                                <td>{{ App\Support\Money::format($request->estimated_total) }}</td>
                                <td>
                                    <span class="badge {{ $request->status->badgeClass() }}">
                                        {{ $request->status->label() }}
                                    </span>
                                </td>
                                <td class="small">
                                    <a href="{{ route('purchase-requests.show', $request) }}">View</a>
                                    @can('update', $request)
                                        <span class="muted">&middot;</span>
                                        <a href="{{ route('purchase-requests.edit', $request) }}">Edit</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $requests])
        @endif
    </div>
@endsection
