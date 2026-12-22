@extends('layouts.app')

@section('title', 'Supplier Portal')

@section('actions')
    <a class="btn btn-primary" href="{{ route('portal.items.index') }}">Items &amp; Supplies by Category</a>
@endsection

@section('content')
    <section class="hero">
        <h2>{{ $supplier->name }}</h2>
        <p>
            This portal shows only the RFQs assigned to your store. Review each requested item, offer only a similar item
            from your inventory (with its brand and price), and submit your best quotation before the deadline.
        </p>
        <div class="row">
            <span class="badge badge-featured">{{ $supplier->code }}</span>
            <span class="badge badge-active">{{ ucfirst($supplier->status) }}</span>
        </div>
    </section>

    <section class="stat-grid">
        @foreach ($stats as $stat)
            <article class="stat">
                <p class="stat-label">{{ $stat['label'] }}</p>
                <p class="stat-value">{{ number_format($stat['value']) }}</p>
                <p class="stat-foot">{{ $stat['foot'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Requests for Quotation</h2>
                <p>RFQs sent to {{ $supplier->name }}.</p>
            </div>
        </div>

        @if ($rfqs->isEmpty())
            <div class="empty">
                <h3>No assigned RFQs</h3>
                <p>When a processed canvassing request is sent to your store, it will appear here with its quotation deadline.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Canvassing reference</th>
                            <th>RFQ number</th>
                            <th>Purpose</th>
                            <th>Items</th>
                            <th>Deadline</th>
                            <th>Quotation</th>
                            <th class="right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rfqs as $rfq)
                            <tr>
                                <td class="mono nowrap">{{ $rfq->request->reference_no }}</td>
                                <td class="mono nowrap">{{ $rfq->rfq_no }}</td>
                                <td style="max-width:300px;">{{ \Illuminate\Support\Str::limit($rfq->request->purpose, 90) }}</td>
                                <td class="nowrap">{{ $rfq->request->items->count() }}</td>
                                <td class="nowrap small">
                                    {{ $rfq->deadline->format('M j, Y') }}
                                    @if ($rfq->isOverdue())
                                        <div class="text-danger">Deadline passed</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($rfq->quotation)
                                        <span class="badge {{ $rfq->quotation->status->badgeClass() }}">{{ $rfq->quotation->status->label() }}</span>
                                        <div class="small muted">{{ \App\Support\Money::format($rfq->quotation->total_amount) }}</div>
                                    @else
                                        <span class="badge badge-draft">Not started</span>
                                    @endif
                                </td>
                                <td class="right">
                                    <div class="table-actions">
                                        <a class="btn btn-sm btn-outline" href="{{ route('portal.rfq.show', $rfq) }}">Open RFQ</a>
                                        @if (! $rfq->isOverdue())
                                            <a class="btn btn-sm btn-primary" href="{{ route('portal.quote.form', $rfq) }}">
                                                {{ $rfq->quotation ? 'Update quote' : 'Submit quote' }}
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.pagination', ['paginator' => $rfqs])
        @endif
    </section>
@endsection
