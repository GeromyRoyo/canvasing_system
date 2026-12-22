<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Canvassing Sheet · {{ $canvassingRequest->reference_no }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-size: 8pt; }
        .doc-head { margin-bottom: 8px; }
        .doc-title { margin: 8px 0; font-size: 10.5pt; }
        .doc-meta { margin-bottom: 8px; }
        .doc-sheet-table { font-size: 7pt; }
        .doc-sheet-table th,
        .doc-sheet-table td { padding: 4px 4px; }
        .blank-line { border-bottom: 1px solid #94a3b8; }
        .notes td { border: 1px solid #cbd5e1; }
    </style>
    @include('pdf.partials.styles')
</head>
<body>
    <div class="doc-head">
        <div class="org">{{ config('canvass.org_name') }}</div>
        <div class="addr">{{ config('canvass.org_address') }}</div>
        <div class="addr">{{ config('canvass.org_email') }} · {{ config('canvass.org_phone') }}</div>
    </div>

    <table class="doc-meta">
        <tr>
            <td>
                <div class="doc-label">Canvassing Sheet No.:</div>
                <div>{{ $canvassingRequest->reference_no }}</div>
                <div style="margin-top:3px;"><span class="doc-label">Date:</span> {{ now()->format('F j, Y') }}</div>
            </td>
            <td style="text-align:right;">
                <div class="doc-label">Requesting Employee:</div>
                <div>{{ $canvassingRequest->requester->name }}</div>
                <div style="margin-top:3px;"><span class="doc-label">Requesting Budget:</span> {{ $canvassingRequest->requesting_budget !== null ? \App\Support\Money::format($canvassingRequest->requesting_budget) : '-' }}</div>
                <div style="margin-top:3px;"><span class="doc-label">Purpose:</span> {{ \Illuminate\Support\Str::limit($canvassingRequest->purpose, 100) }}</div>
            </td>
        </tr>
    </table>

    <div class="doc-title">Canvassing Sheet / Supplier Item and Price Reference</div>

    <table style="width:100%;font-size:9pt;margin-bottom:7px;">
        <tr>
            <td style="width:15%;"><span class="doc-label">Supplier / Store:</span></td>
            <td class="blank-line" style="width:35%;">&nbsp;</td>
            <td style="width:15%;padding-left:12px;"><span class="doc-label">Contact person:</span></td>
            <td class="blank-line">&nbsp;</td>
        </tr>
        <tr>
            <td><span class="doc-label">Address:</span></td>
            <td class="blank-line">&nbsp;</td>
            <td style="padding-left:12px;"><span class="doc-label">Contact number:</span></td>
            <td class="blank-line">&nbsp;</td>
        </tr>
    </table>

    <p style="font-size:8pt;text-align:justify;margin:0 0 6px;">
        Please check the items below against your current inventory. If you carry the item, indicate the brand/model
        offered, unit price, total price, available quantity, and delivery time. If the item is not available, mark
        <strong>No</strong> under availability. This sheet is for item lookup and price reference only; a formal Request
        for Quotation will follow for selected suppliers.
    </p>

    <table class="doc-sheet-table">
        <thead>
            <tr>
                <th style="width:3%;">#</th>
                <th style="width:20%;">Item</th>
                <th style="width:5%;" class="right">Qty</th>
                <th style="width:5%;">Unit</th>
                <th style="width:24%;">Preferred Specifications</th>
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
                    <td class="right">{{ $item->quantityLabel() }}</td>
                    <td>{{ $item->unit }}</td>
                    <td>{{ $item->specifications ?: '—' }}</td>
                    <td style="text-align:center;">[&nbsp;&nbsp;] Yes&nbsp; [&nbsp;&nbsp;] No</td>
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

    <table class="notes" style="width:100%;border-collapse:collapse;margin-top:7px;font-size:8pt;">
        <tr>
            <td style="width:58%;vertical-align:top;">
                <span class="doc-label">Supplier notes</span>
                <div style="height:28px;">&nbsp;</div>
            </td>
            <td style="width:4%;border:none;"></td>
            <td style="vertical-align:top;">
                <span class="doc-label">Validity of prices</span>
                <div style="height:28px;">&nbsp;</div>
            </td>
        </tr>
    </table>

    <table class="doc-signatures" style="margin-top:24px;">
        <tr>
            <td>
                <div class="doc-signature">
                    <div style="height:26px;"></div>
                    <div class="line">&nbsp;</div>
                    <div class="role">Supplier Representative · Printed Name, Signature and Date</div>
                </div>
            </td>
            <td class="gap"></td>
            <td>
                <div class="doc-signature">
                    <div style="height:26px;"></div>
                    <div class="line">{{ $canvassingRequest->requester->name }}</div>
                    <div class="role">{{ $canvassingRequest->requester->position ?: 'Employee' }} · Received by</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="doc-footer">
        {{ $canvassingRequest->reference_no }} · Canvassing sheet for supplier item lookup and price reference
    </div>
</body>
</html>
