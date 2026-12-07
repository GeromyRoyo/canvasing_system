@extends('layouts.vendor')

@section('title', $quotation->number)

@section('actions')
    <a class="btn btn-outline" href="{{ route('vendor.dashboard') }}">&larr; My RFQs</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $quotation->number }}</h2>
            <p>RFQ {{ $quotation->rfq->number }}</p>
        </div>
        <span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span>
    </div>

    <div class="split">
        <div class="card">
            <div class="card-head"><h2>Submitted prices</h2></div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Unit price</th>
                            <th>Subtotal</th>
                            <th>Compliant</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($quotation->items as $item)
                            <tr>
                                <td><strong>{{ $item->rfqItem->item_name }}</strong></td>
                                <td>{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                                <td>{{ App\Support\Money::format($item->unit_price) }}</td>
                                <td>{{ App\Support\Money::format($item->subtotal) }}</td>
                                <td>{!! $item->is_compliant ? '<span class="badge badge-approved">Yes</span>' : '<span class="badge badge-rejected">No</span>' !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <aside class="stack side-panel">
            <div class="card">
                <div class="card-head"><h2>Totals</h2></div>
                <div class="card-body stack-sm small">
                    <div class="row-between"><span class="muted">Items + tax</span><strong>{{ App\Support\Money::format($quotation->subtotal + $quotation->tax_amount) }}</strong></div>
                    <div class="row-between"><span class="muted">Delivery</span><strong>{{ App\Support\Money::format($quotation->delivery_fee) }}</strong></div>
                    <div class="row-between"><span class="muted">Discount</span><strong>− {{ App\Support\Money::format($quotation->discount_amount) }}</strong></div>
                    <div class="row-between"><span class="muted">Total</span><strong>{{ App\Support\Money::format($quotation->total_amount) }}</strong></div>
                </div>
            </div>

            @can('update', $quotation)
                <div class="stack-sm">
                    <a class="btn btn-outline" href="{{ route('vendor.quotations.edit', $quotation) }}">Edit quotation</a>
                    @can('submit', $quotation)
                        <form method="POST" action="{{ route('vendor.quotations.submit', $quotation) }}">
                            @csrf
                            <button class="btn btn-primary" type="submit">Submit quotation</button>
                        </form>
                    @endcan
                </div>
            @endcan
        </aside>
    </div>
@endsection
