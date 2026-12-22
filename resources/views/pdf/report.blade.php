<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Canvassing Report · {{ $canvassingRequest->reference_no }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-size: 8.5pt; }
        .doc-head { margin-bottom: 10px; }
        .doc-title { margin: 10px 0; font-size: 11pt; }
        .doc-sheet-table { font-size: 7.5pt; }
        .doc-sheet-table th,
        .doc-sheet-table td { padding: 4px 5px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .meta-table td { padding: 3px 6px; vertical-align: top; border: 1px solid #cbd5e1; font-size: 8pt; }
        .meta-table td.head { width: 18%; background: #f1f5f9; font-weight: bold; }
        .section-label {
            margin: 10px 0 4px;
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #0f766e;
        }
        .price { text-align: right; white-space: nowrap; }
        .summary-total { font-weight: bold; }
    </style>
    @include('pdf.partials.styles')
</head>
<body>
    @php
        $rfqs = $canvassingRequest->rfqs
            ->sortBy(fn ($rfq) => $rfq->supplier->name)
            ->values();
        $totalEstimated = $canvassingRequest->totalEstimated();
        $requestingBudget = $canvassingRequest->requesting_budget !== null ? (float) $canvassingRequest->requesting_budget : null;
        $budgetBalance = $requestingBudget !== null ? $requestingBudget - $totalEstimated : null;
    @endphp

    <div class="doc-head">
        <div class="org">{{ config('canvass.org_name') }}</div>
        <div class="addr">{{ config('canvass.org_address') }}</div>
        <div class="addr">{{ config('canvass.org_email') }} · {{ config('canvass.org_phone') }}</div>
    </div>

    <div class="doc-title">Canvassing Report</div>

    <table class="doc-meta">
        <tr>
            <td>
                <div class="doc-label">Report No.:</div>
                <div>{{ $canvassingRequest->report_no ?: '—' }}</div>
                <div style="margin-top:3px;"><span class="doc-label">Canvassing Ref.:</span> {{ $canvassingRequest->reference_no }}</div>
            </td>
            <td style="text-align:right;">
                <div class="doc-label">Report Date:</div>
                <div>{{ ($canvassingRequest->report_generated_at ?? now())->format('F j, Y') }}</div>
                <div style="margin-top:3px;"><span class="doc-label">Deadline:</span> {{ $canvassingRequest->quotation_deadline?->format('F j, Y') ?: '—' }}</div>
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td class="head">Purpose</td>
            <td colspan="3">{{ $canvassingRequest->purpose }}</td>
        </tr>
        <tr>
            <td class="head">Requesting employee</td>
            <td>{{ $canvassingRequest->requester->name }} · {{ $canvassingRequest->requester->position ?: 'Employee' }}</td>
            <td class="head">Completed on</td>
            <td>{{ $canvassingRequest->report_submitted_at?->format('M j, Y') ?: '—' }}</td>
        </tr>
        <tr>
            <td class="head">Requesting budget</td>
            <td>{{ $requestingBudget !== null ? \App\Support\Money::format($requestingBudget) : '—' }}</td>
            <td class="head">Budget balance</td>
            <td class="summary-total" style="{{ $budgetBalance !== null && $budgetBalance < 0 ? 'color:#b91c1c;' : 'color:#047857;' }}">
                {{ $budgetBalance !== null ? \App\Support\Money::format($budgetBalance) : '—' }}
            </td>
        </tr>
        <tr>
            <td class="head">Total estimated expenditure</td>
            <td class="summary-total" colspan="3">{{ \App\Support\Money::format($totalEstimated) }}</td>
        </tr>
    </table>

    <div class="section-label">Selected items</div>
    <table class="doc-sheet-table">
        <thead>
            <tr>
                <th style="width:3%;">#</th>
                <th style="width:24%;">Item</th>
                <th style="width:10%;">Qty</th>
                <th style="width:21%;">Selected supplier</th>
                <th style="width:16%;">Brand / Model offered</th>
                <th style="width:12%;" class="price">Unit price</th>
                <th style="width:14%;" class="price">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($canvassingRequest->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $item->name }}</strong><br>
                        <span class="muted">{{ $item->category }}</span>
                    </td>
                    <td>{{ $item->quantityLabel() }} {{ $item->unit }}</td>
                    <td>
                        @if ($item->selection)
                            <strong>{{ $item->selection->supplier->name }}</strong>
                            @if ($item->selection->quotationItem?->is_alternative)
                                <div class="muted">(Alternative)</div>
                            @endif
                        @else
                            <span class="muted">Not selected</span>
                        @endif
                    </td>
                    <td>{{ trim(($item->selection?->quotationItem?->brand ?: '—').' '.($item->selection?->quotationItem?->model ?: '')) }}</td>
                    <td class="price">{{ $item->selection ? \App\Support\Money::format($item->selection->unit_price) : '—' }}</td>
                    <td class="price">{{ $item->selection ? \App\Support\Money::format($item->selection->total_price) : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="6" style="text-align:right;">Total estimated expenditure</th>
                <th class="price">{{ \App\Support\Money::format($totalEstimated) }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="section-label">Suppliers</div>
    <table class="doc-sheet-table">
        <thead>
            <tr>
                <th style="width:70%;">Supplier name</th>
                <th style="width:30%;" class="price">Quoted total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rfqs as $rfq)
                <tr>
                    <td><strong>{{ $rfq->supplier->name }}</strong></td>
                    <td class="price">{{ $rfq->quotation ? \App\Support\Money::format($rfq->quotation->total_amount) : 'No quotation' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-label">Recommendation</div>
    <p style="text-align:justify;margin:0 0 6px;">
        After comparing the submitted quotations, the canvassing team recommends the supplier selections indicated above.
        The total estimated expenditure is <strong>{{ \App\Support\Money::format($totalEstimated) }}</strong>.
        @if ($requestingBudget !== null)
            The requesting budget is <strong>{{ \App\Support\Money::format($requestingBudget) }}</strong>
            @if ($budgetBalance !== null && $budgetBalance >= 0)
                , leaving a balance of <strong>{{ \App\Support\Money::format($budgetBalance) }}</strong>.
            @else
                , which is <strong>{{ \App\Support\Money::format(abs((float) $budgetBalance)) }}</strong> below the selected total.
            @endif
        @endif
        Where the selected supplier did not offer the lowest comparable price, the employee recorded a justification.
    </p>

    <table class="doc-signatures" style="margin-top:26px;">
        <tr>
            <td>
                <div class="doc-signature">
                    <div style="height:30px;"></div>
                    <div class="line">{{ $canvassingRequest->requester->name }}</div>
                    <div class="role">{{ $canvassingRequest->requester->position ?: 'Employee' }} · Prepared by</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="doc-footer">
        {{ $canvassingRequest->report_no ?: $canvassingRequest->reference_no }} · Generated by {{ config('canvass.org_name') }} canvassing system
    </div>
</body>
</html>
