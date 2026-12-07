<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $order->number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 10px; color: #0f172a; margin: 28px; }
        .head { display: flex; justify-content: space-between; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
        .org { font-size: 15px; font-weight: bold; }
        .title { font-size: 12px; color: #475569; margin-top: 4px; }
        .ref { text-align: right; }
        .ref strong { font-size: 14px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta td { padding: 4px 6px; border: 1px solid #cbd5e1; vertical-align: top; }
        .meta .k { color: #64748b; font-size: 8px; text-transform: uppercase; }
        .meta .v { font-weight: bold; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        table.items th { background: #f1f5f9; font-size: 9px; text-transform: uppercase; }
        .num { text-align: right; }
        .notes { margin-top: 14px; }
        .sign { margin-top: 34px; display: flex; justify-content: space-between; }
    </style>
</head>
<body>
    <div class="head">
        <div>
            <div class="org">{{ config('canvass.org_name') }}</div>
            <div class="title">Purchase Order</div>
            <div>{{ $order->supplier->business_name }}</div>
        </div>
        <div class="ref">
            <strong>{{ $order->number }}</strong>
            <div>{{ $order->status->label() }}</div>
            <div>{{ $order->order_date->format('F d, Y') }}</div>
        </div>
    </div>

    <table class="meta">
        <tr>
            <td><div class="k">Purchase request</div><div class="v">{{ $order->purchaseRequest->number }}</div></td>
            <td><div class="k">RFQ</div><div class="v">{{ $order->rfq->number }}</div></td>
        </tr>
        <tr>
            <td><div class="k">Abstract</div><div class="v">{{ $order->abstract->number }}</div></td>
            <td><div class="k">Department</div><div class="v">{{ $order->purchaseRequest->department->name }}</div></td>
        </tr>
        <tr>
            <td><div class="k">Expected delivery</div><div class="v">{{ optional($order->expected_delivery_date)->format('F d, Y') ?: '—' }}</div></td>
            <td><div class="k">Payment terms</div><div class="v">{{ $order->payment_terms ?: 'To be agreed' }}</div></td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>#</th>
                <th>Item</th>
                <th>Qty</th>
                <th>Unit</th>
                <th>Unit price</th>
                <th>Tax</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $item->item_name }}</strong>
                        @if ($item->specifications)<div>{{ $item->specifications }}</div>@endif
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
                <td class="num"><strong>{{ App\Support\Money::format($order->total_amount) }}</strong></td>
            </tr>
        </tfoot>
    </table>

    <div class="notes">Please deliver in accordance with the stated schedule and payment terms.</div>

    <div class="sign">
        <div>Prepared by: {{ $order->creator->name }}</div>
        <div>Authorized signatory: {{ $order->authorized_signatory ?: '____________________' }}</div>
    </div>
</body>
</html>
