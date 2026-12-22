@extends('layouts.print')

@section('title', 'Canvassing Sheet · '.$canvassingRequest->reference_no)

@section('actions')
    <a class="btn btn-sm btn-primary" href="{{ route('canvassing.sheet.pdf', $canvassingRequest) }}">Download PDF</a>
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
                <div class="doc-label">Canvassing Sheet No.:</div>
                <div>{{ $canvassingRequest->reference_no }}</div>
                <div style="margin-top:5px;"><span class="doc-label">Date:</span> {{ now()->format('F j, Y') }}</div>
            </div>
            <div style="text-align:right;">
                <div class="doc-label">Requesting Employee:</div>
                <div>{{ $canvassingRequest->requester->name }}</div>
                <div style="margin-top:5px;"><span class="doc-label">Requesting Budget:</span> {{ $canvassingRequest->requesting_budget !== null ? \App\Support\Money::format($canvassingRequest->requesting_budget) : '—' }}</div>
                <div style="margin-top:5px;"><span class="doc-label">Purpose:</span> {{ \Illuminate\Support\Str::limit($canvassingRequest->purpose, 90) }}</div>
            </div>
        </div>

        <div class="doc-title">Canvassing Sheet / Supplier Item and Price Reference</div>

        <table style="width:100%;font-size:10pt;margin-bottom:10px;">
            <tr>
                <td style="width:16%;"><span class="doc-label">Supplier / Store:</span></td>
                <td style="width:34%;border-bottom:1px solid #94a3b8;">&nbsp;</td>
                <td style="width:16%;padding-left:14px;"><span class="doc-label">Contact person:</span></td>
                <td style="border-bottom:1px solid #94a3b8;">&nbsp;</td>
            </tr>
            <tr>
                <td><span class="doc-label">Address:</span></td>
                <td style="border-bottom:1px solid #94a3b8;">&nbsp;</td>
                <td style="padding-left:14px;"><span class="doc-label">Contact number:</span></td>
                <td style="border-bottom:1px solid #94a3b8;">&nbsp;</td>
            </tr>
        </table>

        <p style="font-size:9.5pt;text-align:justify;margin-bottom:8px;">
            Please check the items below against your current inventory. If you carry the item, indicate the brand/model
            offered, unit price, total price, available quantity, and delivery time. If the item is not available, mark
            <strong>No</strong> under availability. This sheet is for item lookup and price reference only; a formal
            Request for Quotation will follow for selected suppliers.
        </p>

        <table class="doc-sheet-table">
            <thead>
                <tr>
                    <th style="width:3%;">#</th>
                    <th style="width:22%;">Item</th>
                    <th style="width:5%;">Qty</th>
                    <th style="width:5%;">Unit</th>
                    <th style="width:20%;">Preferred Specifications</th>
                    <th style="width:8%;">Available?<br>Yes / No</th>
                    <th style="width:12%;">Brand / Model Offered</th>
                    <th style="width:7%;">Unit Price</th>
                    <th style="width:7%;">Total Price</th>
                    <th style="width:8%;">Delivery Time</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($canvassingRequest->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->quantityLabel() }}</td>
                        <td>{{ $item->unit }}</td>
                        <td>{{ $item->specifications ?: '—' }}</td>
                        <td style="text-align:center;">☐ Yes&nbsp;&nbsp;☐ No</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="8" style="text-align:right;font-weight:bold;">Grand Total</td>
                    <td>&nbsp;</td>
                    <td colspan="2">&nbsp;</td>
                </tr>
            </tbody>
        </table>

        <div style="display:flex;gap:24px;margin-top:10px;">
            <div style="flex:1.4;">
                <div class="doc-label">Supplier notes</div>
                <div style="height:36px;border:1px solid #cbd5e1;margin-top:4px;">&nbsp;</div>
            </div>
            <div style="flex:1;">
                <div class="doc-label">Validity of prices</div>
                <div style="height:36px;border:1px solid #cbd5e1;margin-top:4px;">&nbsp;</div>
            </div>
        </div>

        <div class="doc-signatures" style="margin-top:28px;">
            <div class="doc-signature">
                <div class="line">&nbsp;</div>
                <div class="role">Supplier Representative · Printed Name, Signature and Date</div>
            </div>
            <div class="doc-signature">
                <div class="line">{{ $canvassingRequest->requester->name }}</div>
                <div class="role">{{ $canvassingRequest->requester->position ?: 'Employee' }} · Received by</div>
            </div>
        </div>

        <div class="doc-footer">
            {{ $canvassingRequest->reference_no }} · Canvassing sheet for supplier item lookup and price reference
        </div>
    </div>
@endsection
