@extends('layouts.print')

@section('title', $rfq->number)

@section('content')
    <div class="sheet">
        <div class="sheet-head">
            <div>
                <div class="org-name">{{ config('canvass.org_name') }}</div>
                <div class="doc-title">Request for Quotation</div>
                <div class="doc-sub">Please quote the items listed below</div>
            </div>
            <div class="doc-ref">
                <strong>{{ $rfq->number }}</strong>
                <div class="status-stamp">{{ $rfq->status->label() }}</div>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-item">
                <div class="k">Purchase request</div>
                <div class="v">{{ $rfq->purchaseRequest->number }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Department</div>
                <div class="v">{{ $rfq->purchaseRequest->department->name }}</div>
            </div>
            <div class="meta-item">
                <div class="k">RFQ date</div>
                <div class="v">{{ $rfq->rfq_date->format('F d, Y') }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Submission deadline</div>
                <div class="v">{{ $rfq->deadline->format('F d, Y g:i A') }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Payment terms</div>
                <div class="v">{{ $rfq->payment_terms ?: 'To be agreed' }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Prepared by</div>
                <div class="v">{{ $rfq->buyer->name }}</div>
            </div>
        </div>

        <div class="notes">
            <strong>Purpose</strong>
            <div>{{ $rfq->purchaseRequest->purpose }}</div>
            @if ($rfq->purchaseRequest->justification)
                <div>{{ $rfq->purchaseRequest->justification }}</div>
            @endif
        </div>

        <table class="sheet-table">
            <thead>
                <tr>
                    <th style="width: 30px;">#</th>
                    <th>Item</th>
                    <th>Specifications</th>
                    <th style="width: 60px;">Qty</th>
                    <th style="width: 60px;">Unit</th>
                    <th style="width: 100px;">Unit price</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rfq->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td><strong>{{ $item->item_name }}</strong></td>
                        <td>{{ $item->specifications ?: '—' }}</td>
                        <td>{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                        <td>{{ $item->unit }}</td>
                        <td></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($rfq->delivery_requirements)
            <div class="notes">
                <strong>Delivery requirements</strong>
                <div>{{ $rfq->delivery_requirements }}</div>
            </div>
        @endif

        <div class="notes">
            <strong>Invited suppliers</strong>
            <div>
                {{ $rfq->suppliers->pluck('supplier.business_name')->implode('; ') ?: 'None' }}
            </div>
        </div>

        <div class="sheet-foot">
            Submit your quotation on or before the deadline shown above.
        </div>
    </div>
@endsection
