@extends('layouts.app')

@section('title', $purchase_order->number)

@section('actions')
    <a class="btn btn-outline" href="{{ route('purchase-orders.index') }}">&larr; All purchase orders</a>
    <a class="btn btn-outline" href="{{ route('purchase-orders.print', $purchase_order) }}">Print PO</a>
    <a class="btn btn-outline" href="{{ route('purchase-orders.pdf', $purchase_order) }}">Download PDF</a>
    @can('issue', $purchase_order)
        @if ($purchase_order->status === App\Enums\PurchaseOrderStatus::Draft)
            <form method="POST" action="{{ route('purchase-orders.issue', $purchase_order) }}">
                @csrf
                <button class="btn btn-primary" type="submit">Issue purchase order</button>
            </form>
        @endif
    @endcan
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $purchase_order->number }}</h2>
            <p>
                {{ $purchase_order->supplier->business_name }} &middot;
                PR {{ $purchase_order->purchaseRequest->number }} &middot;
                RFQ {{ $purchase_order->rfq->number }}
            </p>
        </div>
        <span class="badge {{ $purchase_order->status->badgeClass() }}">{{ $purchase_order->status->label() }}</span>
    </div>

    @if ($purchase_order->status === App\Enums\PurchaseOrderStatus::Issued)
        <div class="alert alert-info">
            <div>
                <strong>This purchase order is issued and locked.</strong>
                Corrections must follow a controlled amendment process.
            </div>
        </div>
    @endif

    <div class="split">
        <div class="card">
            <div class="card-head"><h2>Ordered items</h2></div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Unit</th>
                            <th>Unit price</th>
                            <th>Tax</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchase_order->items as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->item_name }}</strong>
                                    @if ($item->specifications)
                                        <div class="muted small">{{ $item->specifications }}</div>
                                    @endif
                                </td>
                                <td>{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                                <td>{{ $item->unit }}</td>
                                <td>{{ App\Support\Money::format($item->unit_price) }}</td>
                                <td>{{ App\Support\Money::format($item->tax_amount) }}</td>
                                <td><strong>{{ App\Support\Money::format($item->total) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-right"><strong>PO total</strong></td>
                            <td><strong>{{ App\Support\Money::format($purchase_order->total_amount) }}</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <aside class="stack side-panel">
            <div class="card">
                <div class="card-head"><h2>Order details</h2></div>
                <div class="card-body stack-sm small">
                    <div class="row-between"><span class="muted">Order date</span><strong>{{ $purchase_order->order_date->format('M d, Y') }}</strong></div>
                    <div class="row-between"><span class="muted">Expected delivery</span><strong>{{ optional($purchase_order->expected_delivery_date)->format('M d, Y') ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">Payment terms</span><strong>{{ $purchase_order->payment_terms ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">Abstract</span><strong>{{ $purchase_order->abstract->number }}</strong></div>
                    <div class="row-between"><span class="muted">Department</span><strong>{{ $purchase_order->purchaseRequest->department->name }}</strong></div>
                    <div class="row-between"><span class="muted">Prepared by</span><strong>{{ $purchase_order->creator->name }}</strong></div>
                    <div class="row-between"><span class="muted">Issued at</span><strong>{{ $purchase_order->issued_at?->format('M d, Y h:i A') ?: '—' }}</strong></div>
                </div>
            </div>
        </aside>
    </div>
@endsection
