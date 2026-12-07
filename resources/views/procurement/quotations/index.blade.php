@extends('layouts.app')

@section('title', 'Quotations')

@section('content')
    <div class="section-title">
        <div>
            <h2>Supplier quotations</h2>
            <p class="muted small">Manual entries and vendor-submitted prices for comparison.</p>
        </div>

        <form class="row" method="GET" action="{{ route('quotations.index') }}">
            <select class="select input-sm" name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach (App\Enums\QuotationStatus::options() as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-sm btn-dark" type="submit">Filter</button></noscript>
        </form>
    </div>

    <div class="card">
        @if ($quotations->isEmpty())
            <div class="empty">
                <h3>No quotations yet</h3>
                <p>Send an RFQ, then record or receive supplier quotations.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Quotation</th>
                            <th>RFQ</th>
                            <th>Supplier</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($quotations as $quotation)
                            <tr>
                                <td><strong>{{ $quotation->number }}</strong></td>
                                <td class="small">{{ $quotation->rfq->number }}</td>
                                <td>{{ $quotation->supplier->business_name }}</td>
                                <td>{{ App\Support\Money::format($quotation->total_amount) }}</td>
                                <td>
                                    <span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span>
                                </td>
                                <td class="small"><a href="{{ route('quotations.show', $quotation) }}">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $quotations])
        @endif
    </div>
@endsection
