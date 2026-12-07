@extends('layouts.print')

@section('title', $abstract->number)

@section('content')
    <div class="sheet">
        <div class="sheet-head">
            <div>
                <div class="org-name">{{ config('canvass.org_name') }}</div>
                <div class="doc-title">Abstract of Canvass</div>
                <div class="doc-sub">Supplier price comparison and award recommendation</div>
            </div>
            <div class="doc-ref">
                <strong>{{ $abstract->number }}</strong>
                <div class="status-stamp">{{ $abstract->status->label() }}</div>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-item">
                <div class="k">RFQ number</div>
                <div class="v">{{ $abstract->rfq->number }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Purchase request</div>
                <div class="v">{{ $abstract->rfq->purchaseRequest->number }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Purpose</div>
                <div class="v">{{ $abstract->rfq->purchaseRequest->purpose }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Prepared by</div>
                <div class="v">{{ $abstract->preparedBy->name }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Award type</div>
                <div class="v">{{ $abstract->award_type->label() }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Total awarded</div>
                <div class="v">{{ App\Support\Money::format($abstract->total_amount) }}</div>
            </div>
        </div>

        @foreach ($comparison as $row)
            <div class="notes">
                <strong>{{ $row['rfq_item']->item_name }} — {{ $row['rfq_item']->quantity }} {{ $row['rfq_item']->unit }}</strong>
                <div>{{ $row['rfq_item']->specifications ?: 'No specification' }}</div>
            </div>

            <table class="sheet-table">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>Unit price</th>
                        <th>Tax</th>
                        <th>Subtotal</th>
                        <th>Total quote</th>
                        <th>Lead time</th>
                        <th>Assessment</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($row['quotes'] as $quote)
                        <tr>
                            <td><strong>{{ $quote['quotation']->supplier->business_name }}</strong></td>
                            <td>{{ $quote['unit_price'] !== null ? App\Support\Money::format($quote['unit_price']) : '—' }}</td>
                            <td>{{ $quote['item'] ? App\Support\Money::format($quote['item']->tax_amount) : '—' }}</td>
                            <td>{{ $quote['subtotal'] !== null ? App\Support\Money::format($quote['subtotal']) : '—' }}</td>
                            <td>{{ App\Support\Money::format($quote['total']) }}</td>
                            <td>{{ $quote['lead_time_days'] ?? '—' }} days</td>
                            <td>
                                @if ($quote['missing']) No quote
                                @elseif ($quote['expired']) Expired
                                @elseif (! $quote['compliant']) Non-compliant
                                @else Higher @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach

        <div class="notes">
            <strong>Recommendation</strong>
            <div>{{ $abstract->recommendation ?: 'Not recorded' }}</div>
            @if ($abstract->justification)
                <div>{{ $abstract->justification }}</div>
            @endif
        </div>

        @if ($abstract->awards->isNotEmpty())
            <table class="sheet-table">
                <thead><tr><th>Awarded supplier</th><th>Amount</th></tr></thead>
                <tbody>
                    @foreach ($abstract->awards as $award)
                        <tr>
                            <td>{{ $award->supplier->business_name }}</td>
                            <td>{{ App\Support\Money::format($award->award_amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="signatures">
            <div>Prepared by: {{ $abstract->preparedBy->name }}</div>
            <div>Approved by: ____________________</div>
        </div>
    </div>
@endsection
