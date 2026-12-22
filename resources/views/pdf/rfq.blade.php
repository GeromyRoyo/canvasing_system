<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Request for Quotation · {{ $rfq->rfq_no }}</title>
    <style>
        @page { size: A4 landscape; margin: 11mm 10mm; }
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
                <div class="doc-label">RFQ No.:</div>
                <div>{{ $rfq->rfq_no }}</div>
                <div style="margin-top:4px;"><span class="doc-label">Date Sent:</span> {{ $rfq->sent_at?->format('F j, Y') ?? now()->format('F j, Y') }}</div>
            </td>
            <td style="text-align:right;">
                <div class="doc-label">Quotation Deadline:</div>
                <div>{{ $rfq->deadline->format('F j, Y') }}</div>
                <div style="margin-top:4px;"><span class="doc-label">Canvassing Ref.:</span> {{ $rfq->request->reference_no }}</div>
            </td>
        </tr>
    </table>

    <div style="margin-bottom:10px;">
        <div class="doc-label">To:</div>
        <div><strong>{{ $rfq->supplier->name }}</strong></div>
        <div>Attention: {{ $rfq->supplier->contact_person }}</div>
        <div>{{ $rfq->supplier->fullAddress() }}</div>
        <div>{{ $rfq->supplier->email }} · {{ $rfq->supplier->phone }}</div>
    </div>

    <div class="doc-title">Request for Quotation</div>

    <p style="margin:0 0 6px;">Dear {{ $rfq->supplier->contact_person }}:</p>

    <p style="text-align:justify;margin:0 0 8px;">
        {{ config('canvass.org_name') }} invites your establishment to submit a formal quotation for the item(s) listed
        below. Please provide your best unit price, total price, available quantity, and estimated delivery time on or
        before <strong>{{ $rfq->deadline->format('F j, Y') }}</strong>.
    </p>

    <table class="doc-sheet-table">
        <thead>
            <tr>
                <th style="width:3%;">#</th>
                <th style="width:24%;">Item</th>
                <th style="width:5%;" class="right">Qty</th>
                <th style="width:5%;">Unit</th>
                <th style="width:28%;">Preferred Specifications</th>
                <th style="width:11%;">Unit Price</th>
                <th style="width:10%;">Total Price</th>
                <th style="width:8%;">Availability</th>
                <th style="width:10%;">Delivery Time</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rfq->request->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->name }}</td>
                    <td class="right">{{ $item->quantityLabel() }}</td>
                    <td>{{ $item->unit }}</td>
                    <td>{{ $item->specifications ?: '—' }}</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="6" style="text-align:right;font-weight:bold;">Grand Total</td>
                <td>&nbsp;</td>
                <td colspan="2">&nbsp;</td>
            </tr>
        </tbody>
    </table>

    <table style="width:100%;margin-top:8px;">
        <tr>
            <td style="width:52%;vertical-align:top;padding-right:12px;">
                <div class="doc-label">Terms and instructions</div>
                <ol style="margin:4px 0 0;padding-left:16px;font-size:8pt;">
                    <li>Submit your quotation through the supplier portal or attach a signed quotation document.</li>
                    <li>Prices must be in Philippine pesos and inclusive of delivery to Urdaneta City, Pangasinan.</li>
                    <li>Indicate the brand, model, and specifications of the product being offered.</li>
                    <li>If the exact item is unavailable, you may offer a clearly labeled alternative or equivalent product.</li>
                    <li>Quotations received after the deadline may no longer be accepted.</li>
                </ol>
            </td>
            <td style="width:48%;vertical-align:top;">
                <div class="doc-label">Requesting employee</div>
                <div style="font-size:9.5pt;margin-top:4px;">{{ $rfq->request->requester->name }}</div>
                <div class="muted" style="font-size:8.5pt;">{{ $rfq->request->requester->position ?: 'Employee' }}</div>
                <div class="muted" style="font-size:8.5pt;">{{ config('canvass.org_name') }}</div>
            </td>
        </tr>
    </table>

    <table class="doc-signatures" style="margin-top:24px;">
        <tr>
            <td>
                <div class="doc-signature">
                    <div style="height:28px;"></div>
                    <div class="line">{{ $rfq->supplier->contact_person }}</div>
                    <div class="role">Supplier Representative · Signature and Date</div>
                </div>
            </td>
            <td class="gap"></td>
            <td>
                <div class="doc-signature">
                    <div style="height:28px;"></div>
                    <div class="line">{{ $rfq->request->requester->name }}</div>
                    <div class="role">Requesting Employee · Signature and Date</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="doc-footer">
        {{ $rfq->rfq_no }} · Please submit your quotation on or before {{ $rfq->deadline->format('F j, Y') }}.
    </div>
</body>
</html>
