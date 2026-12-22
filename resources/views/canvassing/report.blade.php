@extends('layouts.app')

@section('title', 'Final Canvassing Report')

@section('actions')
    <a class="btn btn-outline" href="{{ route('canvassing.report.showPdf', $canvassingRequest) }}" target="_blank">Show PDF</a>
    <a class="btn btn-outline" href="{{ route('canvassing.report.pdf', $canvassingRequest) }}">Download PDF</a>
    <button class="btn btn-primary" type="button" onclick="window.print()">Print</button>
@endsection

@section('content')
    @php
        $rfqs = $canvassingRequest->rfqs
            ->sortBy(fn ($rfq) => $rfq->supplier->name)
            ->values();
        $budgetBalance = $canvassingRequest->requesting_budget !== null
            ? (float) $canvassingRequest->requesting_budget - $canvassingRequest->totalEstimated()
            : null;
    @endphp

    <section class="detail-hero">
        <div>
            <div class="row" style="gap:10px;">
                <h2>Canvassing Report</h2>
                @include('partials.status-badge', ['status' => $canvassingRequest->status])
            </div>
            <p class="reference mt-1">{{ $canvassingRequest->report_no }}</p>
            <p class="muted mt-1"><strong>Project:</strong> {{ $canvassingRequest->purpose }}</p>
        </div>
        <div class="actions">
            <a class="btn btn-outline" href="{{ route('canvassing.comparison', $canvassingRequest) }}">Back to comparison</a>
            @if ($canSubmit)
                <form method="POST" action="{{ route('canvassing.report.submit', $canvassingRequest) }}" onsubmit="return confirm('Mark this canvassing report as completed?');">
                    @csrf
                    <button class="btn btn-primary" type="submit">Mark as completed</button>
                </form>
            @endif
        </div>
    </section>

    <section class="price-highlight">
        <div class="price-box">
            <div class="label">Canvassing reference</div>
            <div class="value" style="font-size:15px;">{{ $canvassingRequest->reference_no }}</div>
        </div>
        <div class="price-box">
            <div class="label">Requesting budget</div>
            <div class="value" style="font-size:16px;">{{ $canvassingRequest->requesting_budget !== null ? \App\Support\Money::format($canvassingRequest->requesting_budget) : '—' }}</div>
        </div>
        <div class="price-box is-best">
            <div class="label">Total estimated expenditure</div>
            <div class="value">{{ \App\Support\Money::format($canvassingRequest->totalEstimated()) }}</div>
        </div>
        <div class="price-box">
            <div class="label">Budget balance</div>
            <div class="value {{ $budgetBalance !== null && $budgetBalance < 0 ? 'text-danger' : 'text-success' }}" style="font-size:16px;">{{ $budgetBalance !== null ? \App\Support\Money::format($budgetBalance) : '—' }}</div>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Selected items</h2>
                <p>Brief list of items to canvass with the chosen supplier and price for each item.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width:4%;">#</th>
                        <th style="width:24%;">Item</th>
                        <th style="width:10%;">Qty</th>
                        <th style="width:20%;">Selected supplier</th>
                        <th style="width:16%;">Brand / Model offered</th>
                        <th class="right" style="width:12%;">Unit price</th>
                        <th class="right" style="width:14%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($canvassingRequest->items as $index => $item)
                        <tr>
                            <td class="muted">{{ $index + 1 }}</td>
                            <td>
                                <div class="cell-main">
                                    <strong>{{ $item->name }}</strong>
                                    <span>{{ $item->category }}</span>
                                </div>
                            </td>
                            <td class="nowrap">{{ $item->quantityLabel() }} {{ $item->unit }}</td>
                            <td>
                                @if ($item->selection)
                                    <strong>{{ $item->selection->supplier->name }}</strong>
                                    @if ($item->selection->quotationItem?->is_alternative)
                                        <div><span class="badge badge-submitted">Alternative</span></div>
                                    @endif
                                @else
                                    <span class="muted small">Not selected</span>
                                @endif
                            </td>
                            <td class="small">{{ trim(($item->selection?->quotationItem?->brand ?: '—').' '.($item->selection?->quotationItem?->model ?: '')) }}</td>
                            <td class="right price-cell">{{ $item->selection ? \App\Support\Money::format($item->selection->unit_price) : '—' }}</td>
                            <td class="right price-cell">{{ $item->selection ? \App\Support\Money::format($item->selection->total_price) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="6" class="right">Total estimated expenditure</th>
                        <th class="right price-cell">{{ \App\Support\Money::format($canvassingRequest->totalEstimated()) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-head"><h2>Suppliers</h2></div>
        <div class="card-body">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Supplier name</th>
                            <th class="right">Quoted total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rfqs as $rfq)
                            <tr>
                                <td><strong>{{ $rfq->supplier->name }}</strong></td>
                                <td class="right price-cell">{{ $rfq->quotation ? \App\Support\Money::format($rfq->quotation->total_amount) : 'No quotation' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-head"><h2>Recommendation</h2></div>
        <div class="card-body stack-sm">
            <p class="small">
                After comparing the submitted quotations, the canvassing team recommends the supplier selections indicated above.
                The total estimated expenditure is <strong>{{ \App\Support\Money::format($canvassingRequest->totalEstimated()) }}</strong>.
                @if ($canvassingRequest->requesting_budget !== null)
                    The requesting budget is <strong>{{ \App\Support\Money::format($canvassingRequest->requesting_budget) }}</strong>,
                    @if ($budgetBalance !== null && $budgetBalance >= 0)
                        leaving a balance of <strong>{{ \App\Support\Money::format($budgetBalance) }}</strong>.
                    @else
                        which is <strong class="text-danger">{{ \App\Support\Money::format(abs((float) $budgetBalance)) }}</strong> below the selected total.
                    @endif
                @endif
            </p>
            <p class="small muted">
                Where the selected supplier did not offer the lowest comparable price, the employee recorded a justification.
            </p>
        </div>
    </section>

    <section class="card">
        <div class="card-head"><h2>Signatures</h2></div>
        <div class="card-body">
            <div class="doc-signatures" style="margin-top:0;">
                <div class="doc-signature">
                    <div style="height:44px;"></div>
                    <div class="line">{{ $canvassingRequest->requester->name }}</div>
                    <div class="role">{{ $canvassingRequest->requester->position ?: 'Employee' }} · Prepared by</div>
                </div>
            </div>
        </div>
    </section>
@endsection
