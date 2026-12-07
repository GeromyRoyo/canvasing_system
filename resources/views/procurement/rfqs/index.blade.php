@extends('layouts.app')

@section('title', 'Request for Quotations')

@section('actions')
    @can('create', App\Models\Rfq::class)
        <a class="btn btn-primary" href="{{ route('rfqs.create') }}">Create RFQ</a>
    @endcan
@endsection

@section('content')
    <div class="section-title">
        <div>
            <h2>Requests for Quotation</h2>
            <p class="muted small">Invite accredited suppliers and collect their quotations.</p>
        </div>

        <form class="row" method="GET" action="{{ route('rfqs.index') }}">
            <select class="select input-sm" name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach (App\Enums\RfqStatus::options() as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-sm btn-dark" type="submit">Filter</button></noscript>
        </form>
    </div>

    <div class="card">
        @if ($rfqs->isEmpty())
            <div class="empty">
                <h3>No RFQs yet</h3>
                <p>Approve a purchase request, then create an RFQ for it.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>RFQ number</th>
                            <th>Purchase request</th>
                            <th>Deadline</th>
                            <th>Suppliers</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rfqs as $rfq)
                            <tr>
                                <td><strong>{{ $rfq->number }}</strong></td>
                                <td class="small">
                                    <strong>{{ $rfq->purchaseRequest->number }}</strong>
                                    <br><span class="muted">{{ $rfq->purchaseRequest->purpose }}</span>
                                </td>
                                <td class="small">{{ $rfq->deadline->format('M d, Y h:i A') }}</td>
                                <td>{{ $rfq->suppliers->count() }}</td>
                                <td>
                                    <span class="badge {{ $rfq->status->badgeClass() }}">{{ $rfq->status->label() }}</span>
                                </td>
                                <td class="small">
                                    <a href="{{ route('rfqs.show', $rfq) }}">View</a>
                                    @can('update', $rfq)
                                        <span class="muted">&middot;</span>
                                        <a href="{{ route('rfqs.edit', $rfq) }}">Edit</a>
                                    @endcan
                                    <span class="muted">&middot;</span>
                                    <a href="{{ route('rfqs.print', $rfq) }}">Print</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $rfqs])
        @endif
    </div>
@endsection
