@extends('layouts.app')

@section('title', $rfq->number)

@section('actions')
    <a class="btn btn-outline" href="{{ route('rfqs.index') }}">&larr; All RFQs</a>
    <a class="btn btn-outline" href="{{ route('rfqs.print', $rfq) }}">Print RFQ</a>
    @can('create', App\Models\AbstractOfCanvass::class)
        @if (! $rfq->abstract && in_array($rfq->status->value, ['sent', 'closed'], true))
            <form method="POST" action="{{ route('abstracts.generate') }}">
                @csrf
                <input type="hidden" name="rfq_id" value="{{ $rfq->id }}">
                <button class="btn btn-outline" type="submit">Generate Abstract</button>
            </form>
        @endif
    @endcan
    @can('update', $rfq)
        <a class="btn btn-outline" href="{{ route('rfqs.edit', $rfq) }}">Edit</a>
    @endcan
    @can('send', $rfq)
        <form method="POST" action="{{ route('rfqs.send', $rfq) }}">
            @csrf
            <button class="btn btn-primary" type="submit">Send to suppliers</button>
        </form>
    @endcan
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $rfq->number }}</h2>
            <p>Related PR {{ $rfq->purchaseRequest->number }} &middot; {{ $rfq->purchaseRequest->purpose }}</p>
        </div>

        <div class="row">
            <span class="badge {{ $rfq->status->badgeClass() }}">{{ $rfq->status->label() }}</span>
            <span class="chip">Deadline {{ $rfq->deadline->format('M d, Y h:i A') }}</span>
        </div>
    </div>

    <div class="split">
        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <div>
                        <h2>Requested items</h2>
                        <p>{{ $rfq->items->count() }} line items</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Specifications</th>
                                <th>Quantity</th>
                                <th>Unit</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rfq->items as $item)
                                <tr>
                                    <td><strong>{{ $item->item_name }}</strong></td>
                                    <td class="small muted">{{ $item->specifications ?: '—' }}</td>
                                    <td>{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                                    <td>{{ $item->unit }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($rfq->quotations->isNotEmpty())
                <div class="card">
                    <div class="card-head"><h2>Received quotations</h2></div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Supplier</th><th>Quotation</th><th>Total</th></tr></thead>
                            <tbody>
                                @foreach ($rfq->quotations as $quotation)
                                    <tr>
                                        <td>{{ $quotation->supplier->business_name }}</td>
                                        <td>{{ $quotation->number }}</td>
                                        <td>{{ App\Support\Money::format($quotation->total_amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <aside class="stack side-panel">
            <div class="card">
                <div class="card-head"><h2>RFQ details</h2></div>
                <div class="card-body stack-sm small">
                    <div class="row-between"><span class="muted">Prepared by</span><strong>{{ $rfq->buyer->name }}</strong></div>
                    <div class="row-between"><span class="muted">RFQ date</span><strong>{{ $rfq->rfq_date->format('M d, Y') }}</strong></div>
                    <div class="row-between"><span class="muted">Sent at</span><strong>{{ $rfq->sent_at?->format('M d, Y h:i A') ?: 'Not sent' }}</strong></div>
                    <div class="row-between"><span class="muted">Payment terms</span><strong>{{ $rfq->payment_terms ?: '—' }}</strong></div>
                    @if ($rfq->delivery_requirements)
                        <div><span class="muted">Delivery requirements</span><br>{{ $rfq->delivery_requirements }}</div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h2>Invited suppliers</h2></div>
                <div class="card-body stack-sm small">
                    @forelse ($rfq->suppliers as $invitation)
                        <div class="row-between">
                            <span>{{ $invitation->supplier->business_name }}</span>
                            <span class="badge badge-draft">{{ $invitation->status->label() }}</span>
                        </div>
                    @empty
                        <p class="muted">No suppliers invited.</p>
                    @endforelse
                </div>
            </div>

            @if ($rfq->status === App\Enums\RfqStatus::Sent)
                <form method="POST" action="{{ route('rfqs.close', $rfq) }}">
                    @csrf
                    <button class="btn btn-outline" type="submit">Close RFQ</button>
                </form>
            @endif

            @can('delete', $rfq)
                <form method="POST" action="{{ route('rfqs.destroy', $rfq) }}"
                    onsubmit="return confirm('Delete this draft RFQ?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-ghost" type="submit">Delete draft</button>
                </form>
            @endcan
        </aside>
    </div>
@endsection
