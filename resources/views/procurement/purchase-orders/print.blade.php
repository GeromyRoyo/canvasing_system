@extends('layouts.print')

@section('title', $purchase_order->number)

@section('content')
    <div class="sheet">
        <div class="sheet-head">
            <div>
                <div class="org-name">{{ config('canvass.org_name') }}</div>
                <div class="doc-title">Purchase Order</div>
                <div class="doc-sub">{{ $purchase_order->supplier->business_name }}</div>
            </div>
            <div class="doc-ref">
                <strong>{{ $purchase_order->number }}</strong>
                <div class="status-stamp">{{ $purchase_order->status->label() }}</div>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-item">
                <div class="k">Purchase request</div>
                <div class="v">{{ $purchase_order->purchaseRequest->number }}</div>
            </div>
            <div class="meta-item">
                <div class="k">RFQ</div>
                <div class="v">{{ $purchase_order->rfq->number }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Abstract</div>
                <div class="v">{{ $purchase_order->abstract->number }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Department</div>
                <div class="v">{{ $purchase_order->purchaseRequest->department->name }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Order date</div>
                <div class="v">{{ $purchase_order->order_date->format('F d, Y') }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Expected delivery</div>
                <div class="v">{{ optional($purchase_order->expected_delivery_date)->format('F d, Y') ?: '—' }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Payment terms</div>
                <div class="v">{{ $purchase_order->payment_terms ?: 'To be agreed' }}</div>
            </div>
            <div class="meta-item">
                <div class="k">Prepared by</div>
                <div class="v">{{ $purchase_order->creator->name }}</div>
            </div>
        </div>

        <table class="sheet-table">
            <thead>
                <tr>
                    <th style="width: 30px;">#</th>
                    <th>Item</th>
                    <th style="width: 60px;">Qty</th>
                    <th style="width: 60px;">Unit</th>
                    <th style="width: 100px;">Unit price</th>
                    <th style="width: 90px;">Tax</th>
                    <th style="width: 100px;" class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($purchase_order->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>
                            <strong>{{ $item->item_name }}</strong>
                            @if ($item->specifications)
                                <div>{{ $item->specifications }}</div>
                            @endif
                        </td>
                        <td>{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                        <td>{{ $item->unit }}</td>
                        <td>{{ App\Support\Money::format($item->unit_price) }}</td>
                        <td>{{ App\Support\Money::format($item->tax_amount) }}</td>
                        <td class="num">{{ App\Support\Money::format($item->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" class="num"><strong>PO total</strong></td>
                    <td class="num"><strong>{{ App\Support\Money::format($purchase_order->total_amount) }}</strong></td>
                </tr>
            </tfoot>
        </table>

        <div class="signatures">
            <div>Prepared by: {{ $purchase_order->creator->name }}</div>
            <div>Authorized signatory: {{ $purchase_order->authorized_signatory ?: '____________________' }}</div>
        </div>

        <div class="sheet-foot">
            Please deliver the items above in accordance with the stated delivery schedule and payment terms.
        </div>
    </div>
@endsection
