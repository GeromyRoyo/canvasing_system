@extends('layouts.vendor')

@section('title', 'My RFQs')

@section('content')
    @if (! $supplier)
        <div class="card">
            <div class="empty">
                <h3>No supplier linked</h3>
                <p>Ask the purchasing office to link this account to your supplier record.</p>
            </div>
        </div>
    @else
        <div class="section-title">
            <div>
                <h2>Requests for quotation</h2>
                <p class="muted small">{{ $supplier->business_name }} &middot; submit prices before each deadline.</p>
            </div>
        </div>

        <div class="card">
            @if ($rfqs->isEmpty())
                <div class="empty">
                    <h3>No RFQs yet</h3>
                    <p>You will see invitations here once the purchasing office sends an RFQ.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>RFQ</th>
                                <th>Purpose</th>
                                <th>Deadline</th>
                                <th>My quotation</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rfqs as $rfq)
                                @php($quotation = $rfq->quotations->first())
                                <tr>
                                    <td><strong>{{ $rfq->number }}</strong></td>
                                    <td class="small">{{ $rfq->purchaseRequest->purpose }}</td>
                                    <td class="small">{{ $rfq->deadline->format('M d, Y h:i A') }}</td>
                                    <td>
                                        @if ($quotation)
                                            <span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span>
                                        @else
                                            <span class="badge badge-draft">Not started</span>
                                        @endif
                                    </td>
                                    <td class="small">
                                        @if ($quotation)
                                            <a href="{{ route('vendor.quotations.show', $quotation) }}">View</a>
                                            @can('update', $quotation)
                                                <span class="muted">&middot;</span>
                                                <a href="{{ route('vendor.quotations.edit', $quotation) }}">Edit</a>
                                            @endcan
                                        @else
                                            <a href="{{ route('vendor.quotations.create', $rfq) }}">Start quotation</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('partials.pagination', ['paginator' => $rfqs])
            @endif
        </div>
    @endif
@endsection
