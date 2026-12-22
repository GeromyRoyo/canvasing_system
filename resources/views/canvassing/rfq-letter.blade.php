@extends('layouts.print')

@section('title', 'Request for Quotation · '.$rfq->rfq_no)

@section('actions')
    <a class="btn btn-sm btn-primary" href="{{ route('canvassing.rfq.pdf', [$rfq->request, $rfq]) }}">Download PDF</a>
@endsection

@section('content')
    <div class="print-sheet landscape">
        <div class="doc-head">
            <div class="org">{{ config('canvass.org_name') }}</div>
            <div class="addr">{{ config('canvass.org_address') }}</div>
            <div class="addr">{{ config('canvass.org_email') }} · {{ config('canvass.org_phone') }}</div>
        </div>

        <div class="doc-meta">
            <div>
                <div class="doc-label">RFQ No.:</div>
                <div>{{ $rfq->rfq_no }}</div>
                <div style="margin-top:6px;"><span class="doc-label">Date Sent:</span> {{ $rfq->sent_at?->format('F j, Y') ?? now()->format('F j, Y') }}</div>
            </div>
            <div style="text-align:right;">
                <div class="doc-label">Quotation Deadline:</div>
                <div>{{ $rfq->deadline->format('F j, Y') }}</div>
                <div style="margin-top:6px;"><span class="doc-label">Canvassing Ref.:</span> {{ $rfq->request->reference_no }}</div>
            </div>
        </div>

        <div style="margin-bottom:12px;">
            <div class="doc-label">To:</div>
            <div><strong>{{ $rfq->supplier->name }}</strong></div>
            <div>Attention: {{ $rfq->supplier->contact_person }}</div>
            <div>{{ $rfq->supplier->fullAddress() }}</div>
            <div>{{ $rfq->supplier->email }} · {{ $rfq->supplier->phone }}</div>
        </div>

        <div class="doc-title">Request for Quotation</div>

        <p>Dear {{ $rfq->supplier->contact_person }}:</p>

        <p style="margin-top:8px;text-align:justify;">
            {{ config('canvass.org_name') }} invites your establishment to submit a formal quotation for the item(s) listed
            below. Please provide your best unit price, total price, available quantity, and estimated delivery time on or
            before <strong>{{ $rfq->deadline->format('F j, Y') }}</strong>.
        </p>

        <table class="doc-sheet-table">
            <thead>
                <tr>
                    <th style="width:3%;">#</th>
                    <th style="width:24%;">Item</th>
                    <th style="width:6%;">Qty</th>
                    <th style="width:5%;">Unit</th>
                    <th style="width:26%;">Preferred Specifications</th>
                    <th style="width:11%;">Unit Price</th>
                    <th style="width:10%;">Total Price</th>
                    <th style="width:10%;">Availability</th>
                    <th style="width:12%;">Delivery Time</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rfq->request->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->quantityLabel() }}</td>
                        <td>{{ $item->unit }}</td>
                        <td>{{ $item->specifications ?: '—' }}</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="display:flex;gap:24px;margin-top:12px;">
            <div style="flex:1;">
                <div class="doc-label">Terms and instructions</div>
                <ol style="margin:6px 0 0;padding-left:18px;font-size:9pt;">
                    <li>Submit your quotation through the supplier portal or attach a signed quotation document.</li>
                    <li>Prices must be in Philippine pesos and inclusive of delivery to Urdaneta City, Pangasinan.</li>
                    <li>Indicate the brand, model, and specifications of the product being offered.</li>
                    <li>If the exact item is unavailable, you may offer a clearly labeled alternative or equivalent product.</li>
                    <li>Quotations received after the deadline may no longer be accepted.</li>
                </ol>
            </div>
            <div style="flex:1;">
                <div class="doc-label">Requesting employee</div>
                <div style="font-size:10pt;margin-top:6px;">{{ $rfq->request->requester->name }}</div>
                <div style="font-size:9pt;color:#475569;">{{ $rfq->request->requester->position ?: 'Employee' }}</div>
                <div style="font-size:9pt;color:#475569;">{{ config('canvass.org_name') }}</div>
            </div>
        </div>

        <div class="doc-signatures" style="margin-top:26px;">
            <div class="doc-signature">
                <div class="line">{{ $rfq->supplier->contact_person }}</div>
                <div class="role">Supplier Representative · Signature and Date</div>
            </div>
            <div class="doc-signature">
                <div class="line">{{ $rfq->request->requester->name }}</div>
                <div class="role">Requesting Employee · Signature and Date</div>
            </div>
        </div>

        <div class="doc-footer">
            {{ $rfq->rfq_no }} · Please submit your quotation on or before {{ $rfq->deadline->format('F j, Y') }}.
        </div>
    </div>
@endsection
