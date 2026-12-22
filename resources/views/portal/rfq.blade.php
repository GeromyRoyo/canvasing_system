@extends('layouts.app')

@section('title', $rfq->rfq_no)

@section('actions')
    <a class="btn btn-outline" href="{{ route('portal.dashboard') }}">Back to RFQs</a>
    @if (! $rfq->isOverdue())
        <a class="btn btn-primary" href="{{ route('portal.quote.form', $rfq) }}">
            {{ $rfq->quotation ? 'Update quotation' : 'Create quotation' }}
        </a>
    @endif
@endsection

@section('content')
    <section class="detail-hero">
        <div>
            <div class="row" style="gap:10px;">
                <h2>Request for Quotation</h2>
                <span class="badge {{ $rfq->status->badgeClass() }}">{{ $rfq->status->label() }}</span>
                @if ($rfq->isOverdue())
                    <span class="badge badge-rejected">Deadline passed</span>
                @endif
            </div>
            <p class="reference mt-1">{{ $rfq->rfq_no }} · Canvassing {{ $rfq->request->reference_no }}</p>
            <p class="muted mt-1">{{ $rfq->request->purpose }}</p>
        </div>
        <div class="actions">
            @if ($rfq->quotation)
                <span class="badge {{ $rfq->quotation->status->badgeClass() }}">{{ $rfq->quotation->status->label() }}</span>
            @endif
        </div>
    </section>

    @if ($rfq->isOverdue())
        <div class="alert alert-warning">
            <div>The quotation deadline has passed. You can still view this RFQ and your submitted quotation, but you can no longer change it.</div>
        </div>
    @endif

    <section class="price-highlight">
        <div class="price-box">
            <div class="label">Date sent</div>
            <div class="value" style="font-size:15px;">{{ $rfq->sent_at?->format('M j, Y') }}</div>
        </div>
        <div class="price-box {{ $rfq->isOverdue() ? 'is-save' : 'is-best' }}">
            <div class="label">Quotation deadline</div>
            <div class="value" style="font-size:15px;">{{ $rfq->deadline->format('M j, Y') }}</div>
        </div>
        <div class="price-box">
            <div class="label">Requested items</div>
            <div class="value">{{ $rfq->request->items->count() }}</div>
        </div>
        <div class="price-box">
            <div class="label">Quoted total</div>
            <div class="value" style="font-size:16px;">{{ $rfq->quotation ? \App\Support\Money::format($rfq->quotation->total_amount) : '—' }}</div>
        </div>
    </section>

    <div class="split">
        <div class="stack">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2>Requested items</h2>
                        <p>Please quote every item. Only items similar to the requested item from your inventory can be offered; if you have no similar item, mark the line as not available when quoting.</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th class="right">Qty</th>
                                <th>Unit</th>
                                <th>Specifications</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rfq->request->items as $index => $item)
                                <tr>
                                    <td class="muted">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="cell-main">
                                            <strong>{{ $item->name }}</strong>
                                        </div>
                                    </td>
                                    <td class="right price-cell">{{ $item->quantityLabel() }}</td>
                                    <td>{{ $item->unit }}</td>
                                    <td class="small muted" style="max-width:280px;">{{ $item->specifications ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($rfq->quotation)
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2>Your submitted quotation</h2>
                            <p>{{ $rfq->quotation->quotation_no }} · {{ $rfq->quotation->status->label() }}</p>
                        </div>
                        @if ($rfq->quotation->document_path)
                            <a class="btn btn-sm btn-outline" href="{{ route('quotations.document', $rfq->quotation) }}">Download uploaded document</a>
                        @endif
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Requested item</th>
                                    <th>Offered product</th>
                                    <th class="right">Unit price</th>
                                    <th>Availability</th>
                                    <th>Delivery</th>
                                    <th class="right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rfq->request->items as $item)
                                    @php($quoteItem = $rfq->quotation->items->firstWhere('canvassing_request_item_id', $item->id))
                                    <tr>
                                        <td>{{ $item->name }}</td>
                                        <td>
                                            @if ($quoteItem)
                                                <div class="cell-main">
                                                    <strong>{{ $quoteItem->product_name }}</strong>
                                                    <span>{{ $quoteItem->category ?: '—' }} · {{ trim(($quoteItem->brand ?: '—').' '.($quoteItem->model ?: '')) }}</span>
                                                </div>
                                                @if ($quoteItem->is_alternative)
                                                    <span class="badge badge-submitted">Alternative / equivalent</span>
                                                @endif
                                            @else
                                                <span class="muted small">Not quoted</span>
                                            @endif
                                        </td>
                                        <td class="right price-cell">{{ $quoteItem ? \App\Support\Money::format($quoteItem->unit_price) : '—' }}</td>
                                        <td class="small">{{ $quoteItem?->availabilityLabel() ?: '—' }}</td>
                                        <td class="small">{{ $quoteItem?->delivery_time ?: '—' }}</td>
                                        <td class="right price-cell">{{ $quoteItem ? \App\Support\Money::format($quoteItem->total_price) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="5" class="right">Quoted total</th>
                                    <th class="right price-cell">{{ \App\Support\Money::format($rfq->quotation->total_amount) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    @if ($rfq->quotation->remarks)
                        <div class="card-body">
                            <p class="label">Your remarks</p>
                            <p class="small muted">{{ $rfq->quotation->remarks }}</p>
                        </div>
                    @endif
                </section>
            @endif
        </div>

        <aside class="stack side-panel">
            <section class="card">
                <div class="card-head"><h2>Buyer information</h2></div>
                <div class="card-body">
                    <dl class="kv">
                        <div>
                            <dt>Organization</dt>
                            <dd>{{ config('canvass.org_name') }}</dd>
                        </div>
                        <div>
                            <dt>Requesting employee</dt>
                            <dd>{{ $rfq->request->requester->name }}</dd>
                        </div>
                        <div>
                            <dt>Position</dt>
                            <dd class="soft">{{ $rfq->request->requester->position ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>RFQ number</dt>
                            <dd class="mono">{{ $rfq->rfq_no }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2>Reminders</h2></div>
                <div class="card-body stack-sm">
                    <p class="small muted">Submit your best prices on or before {{ $rfq->deadline->format('F j, Y') }}.</p>
                    <p class="small muted">You may update your quotation before the deadline.</p>
                    <p class="small muted">Offer only items from your inventory that are similar to the requested items. If you have no similar item, tick “We cannot supply this item” for that line.</p>
                </div>
            </section>
        </aside>
    </div>
@endsection
