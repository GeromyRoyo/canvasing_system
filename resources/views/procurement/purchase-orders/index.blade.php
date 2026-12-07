@extends('layouts.app')

@section('title', 'Purchase orders')

@section('content')
    <div class="section-title">
        <div>
            <h2>Purchase orders</h2>
            <p class="muted small">Issued after final approval of an Abstract of Canvass.</p>
        </div>
    </div>

    <div class="card">
        @if ($orders->isEmpty())
            <div class="empty">
                <h3>No purchase orders yet</h3>
                <p>Approve an abstract, then generate the purchase order from it.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>PO number</th>
                            <th>Supplier</th>
                            <th>Purchase request</th>
                            <th>Order date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td><strong>{{ $order->number }}</strong></td>
                                <td>{{ $order->supplier->business_name }}</td>
                                <td class="small">{{ $order->purchaseRequest->number }}</td>
                                <td class="small">{{ $order->order_date->format('M d, Y') }}</td>
                                <td>{{ App\Support\Money::format($order->total_amount) }}</td>
                                <td>
                                    <span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
                                </td>
                                <td class="small"><a href="{{ route('purchase-orders.show', $order) }}">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $orders])
        @endif
    </div>
@endsection
