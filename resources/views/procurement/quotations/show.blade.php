@extends('layouts.app')

@section('title', $quotation->number)

@section('actions')
    <a class="btn btn-outline" href="{{ route('quotations.index') }}">&larr; All quotations</a>
    @can('update', $quotation)
        <a class="btn btn-outline" href="{{ route('quotations.edit', $quotation) }}">Edit</a>
    @endcan
    @can('submit', $quotation)
        <form method="POST" action="{{ route('quotations.submit', $quotation) }}">
            @csrf
            <button class="btn btn-primary" type="submit">Submit quotation</button>
        </form>
    @endcan
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $quotation->number }}</h2>
            <p>{{ $quotation->supplier->business_name }} &middot; RFQ {{ $quotation->rfq->number }}</p>
        </div>
        <span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span>
    </div>

    <div class="split">
        <div class="stack">
            <div class="card">
                <div class="card-head"><h2>Quoted items</h2></div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Unit price</th>
                                <th>Tax</th>
                                <th>Subtotal</th>
                                <th>Compliant</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($quotation->items as $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item->rfqItem->item_name }}</strong>
                                        @if ($item->specs_offered)
                                            <div class="muted small">{{ $item->specs_offered }}</div>
                                        @endif
                                    </td>
                                    <td>{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                                    <td>{{ App\Support\Money::format($item->unit_price) }}</td>
                                    <td>{{ App\Support\Money::format($item->tax_amount) }}</td>
                                    <td>{{ App\Support\Money::format($item->subtotal) }}</td>
                                    <td>{!! $item->is_compliant ? '<span class="badge badge-approved">Yes</span>' : '<span class="badge badge-rejected">No</span>' !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h2>Documents</h2></div>
                <div class="card-body">
                    @forelse ($quotation->documents as $document)
                        <div class="row-between small">
                            <span>
                                <strong>{{ $document->type }}</strong><br>
                                <a href="{{ route('quotations.documents.download', $document) }}">{{ $document->original_name }}</a>
                            </span>
                            @can('update', $quotation)
                                <form method="POST" action="{{ route('quotations.documents.destroy', $document) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-ghost" type="submit">Remove</button>
                                </form>
                            @endcan
                        </div>
                    @empty
                        <p class="muted small">No documents uploaded.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <aside class="stack side-panel">
            <div class="card">
                <div class="card-head"><h2>Totals</h2></div>
                <div class="card-body stack-sm small">
                    <div class="row-between"><span class="muted">Items</span><strong>{{ App\Support\Money::format($quotation->subtotal) }}</strong></div>
                    <div class="row-between"><span class="muted">Tax</span><strong>{{ App\Support\Money::format($quotation->tax_amount) }}</strong></div>
                    <div class="row-between"><span class="muted">Delivery</span><strong>{{ App\Support\Money::format($quotation->delivery_fee) }}</strong></div>
                    <div class="row-between"><span class="muted">Discount</span><strong>− {{ App\Support\Money::format($quotation->discount_amount) }}</strong></div>
                    <div class="row-between"><span class="muted">Total</span><strong>{{ App\Support\Money::format($quotation->total_amount) }}</strong></div>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h2>Terms</h2></div>
                <div class="card-body stack-sm small">
                    <div class="row-between"><span class="muted">Lead time</span><strong>{{ $quotation->lead_time_days ?? '—' }} days</strong></div>
                    <div class="row-between"><span class="muted">Payment terms</span><strong>{{ $quotation->payment_terms ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">Valid until</span><strong>{{ optional($quotation->validity_date)->format('M d, Y') ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">Submitted</span><strong>{{ $quotation->submitted_at?->format('M d, Y h:i A') ?: '—' }}</strong></div>
                </div>
            </div>

            @can('delete', $quotation)
                <form method="POST" action="{{ route('quotations.destroy', $quotation) }}"
                    onsubmit="return confirm('Delete this quotation?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-ghost" type="submit">Delete quotation</button>
                </form>
            @endcan
        </aside>
    </div>
@endsection
