@extends('layouts.app')

@section('title', $canvassingRequest->reference_no)

@section('actions')
    <a class="btn btn-outline" href="{{ route('canvassing.index') }}">Back to requests</a>
@endsection

@section('content')
    @php($currentUser = auth()->user())

    <section class="detail-hero">
        <div>
            <div class="row" style="gap:10px;">
                <h2>Request for Canvassing</h2>
                @include('partials.status-badge', ['status' => $canvassingRequest->status])
            </div>
            <p class="reference mt-1">{{ $canvassingRequest->reference_no }}</p>
            <p class="muted mt-1">{{ $canvassingRequest->purpose }}</p>
        </div>
        <div class="actions">
            @if ($canvassingRequest->canBeEditedBy($currentUser))
                <a class="btn btn-outline" href="{{ route('canvassing.edit', $canvassingRequest) }}">Edit request</a>
                <form method="POST" action="{{ route('canvassing.destroy', $canvassingRequest) }}" onsubmit="return confirm('Delete this canvassing request? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger" type="submit">Delete</button>
                </form>
            @endif

            @if ($canvassingRequest->canSelectSuppliers() && $canManage)
                <a class="btn {{ $canvassingRequest->rfqs->isEmpty() ? 'btn-primary' : 'btn-outline' }}" href="{{ route('canvassing.suppliers', $canvassingRequest) }}">
                    {{ $canvassingRequest->rfqs->isEmpty() ? 'Select 3 suppliers' : 'Change 3 suppliers' }}
                </a>
            @endif

            @if ($canvassingRequest->rfqs->isNotEmpty())
                <a class="btn btn-primary" href="{{ route('canvassing.comparison', $canvassingRequest) }}">Compare quotations</a>
            @endif

            @if ($canvassingRequest->selections->isNotEmpty())
                <a class="btn btn-dark" href="{{ route('canvassing.report', $canvassingRequest) }}">View final report</a>
            @endif
        </div>
    </section>

    @if ($canvassingRequest->items->isNotEmpty())
        <section class="card">
            <div class="card-head">
                <div>
                    <h2>Request and canvassing forms</h2>
                    <p>Generate the printable forms for this saved request. Give the canvassing form to suppliers for item lookup and price reference.</p>
                </div>
            </div>
            <div class="card-body">
                <div class="actions">
                    <a class="btn btn-primary" href="{{ route('canvassing.letter.pdf', $canvassingRequest) }}">Generate request form (PDF)</a>
                    <a class="btn btn-primary" href="{{ route('canvassing.sheet.pdf', $canvassingRequest) }}">Generate canvassing form (PDF)</a>
                    <a class="btn btn-outline" href="{{ route('canvassing.letter', $canvassingRequest) }}" target="_blank">Preview request form</a>
                    <a class="btn btn-outline" href="{{ route('canvassing.sheet', $canvassingRequest) }}" target="_blank">Preview canvassing form</a>
                </div>
            </div>
        </section>
    @endif

    <section class="price-highlight">
        <div class="price-box">
            <div class="label">Request overview</div>
            <div class="value" style="font-size:16px;">{{ $canvassingRequest->items->count() }} items · {{ $canvassingRequest->rfqs->count() }} suppliers</div>
        </div>
        <div class="price-box">
            <div class="label">Requesting budget</div>
            <div class="value" style="font-size:16px;">{{ $canvassingRequest->requesting_budget !== null ? \App\Support\Money::format($canvassingRequest->requesting_budget) : '—' }}</div>
        </div>
        <div class="price-box {{ $canvassingRequest->selections->isNotEmpty() ? 'is-best' : '' }}">
            <div class="label">Selected total</div>
            <div class="value">{{ \App\Support\Money::format($canvassingRequest->totalEstimated()) }}</div>
        </div>
        <div class="price-box">
            <div class="label">Quotation deadline</div>
            <div class="value" style="font-size:15px;">{{ $canvassingRequest->quotation_deadline?->format('M j, Y') ?: 'Not set' }}</div>
        </div>
    </section>

    <div class="split">
        <div class="stack">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2>Requested items</h2>
                        <p>Quantities and preferred specifications sent to suppliers.</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th>Category</th>
                                <th class="right">Qty</th>
                                <th>Unit</th>
                                <th>Specifications</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($canvassingRequest->items as $index => $item)
                                <tr>
                                    <td class="muted">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="cell-main">
                                            <strong>{{ $item->name }}</strong>
                                        </div>
                                    </td>
                                    <td>{{ $item->category ?: '—' }}</td>
                                    <td class="right price-cell">{{ $item->quantityLabel() }}</td>
                                    <td>{{ $item->unit }}</td>
                                    <td class="small muted" style="max-width:280px;">{{ $item->specifications ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($canvassingRequest->rfqs->isNotEmpty())
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2>Suppliers and RFQs</h2>
                            <p>Three suppliers received a formal Request for Quotation.</p>
                        </div>
                        <a class="btn btn-sm btn-outline" href="{{ route('canvassing.comparison', $canvassingRequest) }}">Open comparison</a>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Supplier</th>
                                    <th>RFQ number</th>
                                    <th>Sent</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th>Quotation</th>
                                    <th class="right">RFQ letter</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($canvassingRequest->rfqs as $rfq)
                                    <tr>
                                        <td>
                                            <div class="cell-main">
                                                <strong>{{ $rfq->supplier->name }}</strong>
                                                <span>{{ $rfq->supplier->city }}, {{ $rfq->supplier->province }}</span>
                                            </div>
                                        </td>
                                        <td class="mono nowrap">{{ $rfq->rfq_no }}</td>
                                        <td class="nowrap small">{{ $rfq->sent_at?->format('M j, Y') ?: '—' }}</td>
                                        <td class="nowrap small">{{ $rfq->deadline->format('M j, Y') }}</td>
                                        <td><span class="badge {{ $rfq->status->badgeClass() }}">{{ $rfq->status->label() }}</span></td>
                                        <td>
                                            @if ($rfq->quotation)
                                                <div class="cell-main">
                                                    <strong>{{ \App\Support\Money::format($rfq->quotation->total_amount) }}</strong>
                                                    <span>{{ $rfq->quotation->quotation_no }} · {{ $rfq->quotation->status->label() }}</span>
                                                </div>
                                                @if ($rfq->quotation->document_path)
                                                    <a class="small" href="{{ route('quotations.document', $rfq->quotation) }}">Download document</a>
                                                @endif
                                            @else
                                                <span class="muted small">Not submitted</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <a class="btn btn-sm btn-outline" href="{{ route('canvassing.rfq.print', [$canvassingRequest, $rfq]) }}" target="_blank">Preview</a>
                                                <a class="btn btn-sm btn-ghost" href="{{ route('canvassing.rfq.pdf', [$canvassingRequest, $rfq]) }}">PDF</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if ($canvassingRequest->selections->isNotEmpty())
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2>Selected suppliers</h2>
                            <p>Employee recommendation based on price, specifications, availability, and quality.</p>
                        </div>
                        <a class="btn btn-sm btn-primary" href="{{ route('canvassing.report', $canvassingRequest) }}">Final report</a>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Selected supplier</th>
                                    <th class="right">Qty</th>
                                    <th class="right">Unit price</th>
                                    <th class="right">Total</th>
                                    <th>Reason</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($canvassingRequest->selections as $selection)
                                    <tr>
                                        <td>{{ $selection->requestItem?->name }}</td>
                                        <td>{{ $selection->supplier?->name }}</td>
                                        <td class="right price-cell">{{ $selection->requestItem?->quantityLabel() }}</td>
                                        <td class="right price-cell">{{ \App\Support\Money::format($selection->unit_price) }}</td>
                                        <td class="right price-cell">{{ \App\Support\Money::format($selection->total_price) }}</td>
                                        <td class="small muted" style="max-width:240px;">{{ $selection->selection_reason ?: 'Lowest comparable price' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="4" class="right">Total estimated expenditure</th>
                                    <th class="right price-cell">{{ \App\Support\Money::format($canvassingRequest->totalEstimated()) }}</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            @endif
        </div>

        <aside class="stack side-panel">
            <section class="card">
                <div class="card-head"><h2>Request information</h2></div>
                <div class="card-body">
                    <dl class="kv">
                        <div>
                            <dt>Employee</dt>
                            <dd>{{ $canvassingRequest->requester->name }}</dd>
                        </div>
                        <div>
                            <dt>Position</dt>
                            <dd class="soft">{{ $canvassingRequest->requester->position ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Requesting budget</dt>
                            <dd>{{ $canvassingRequest->requesting_budget !== null ? \App\Support\Money::format($canvassingRequest->requesting_budget) : '—' }}</dd>
                        </div>
                        <div>
                            <dt>Created</dt>
                            <dd class="soft">{{ $canvassingRequest->created_at->format('M j, Y g:i A') }}</dd>
                        </div>
                        <div>
                            <dt>Generated</dt>
                            <dd class="soft">{{ $canvassingRequest->submitted_at?->format('M j, Y g:i A') ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Sent to suppliers</dt>
                            <dd class="soft">{{ $canvassingRequest->sent_at?->format('M j, Y g:i A') ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Report number</dt>
                            <dd class="mono">{{ $canvassingRequest->report_no ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Completed</dt>
                            <dd class="soft">{{ $canvassingRequest->report_submitted_at?->format('M j, Y g:i A') ?: '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2>Workflow timeline</h2></div>
                <div class="card-body">
                    <ul class="timeline">
                        <li class="is-submitted">
                            <span class="when">{{ ($canvassingRequest->submitted_at ?? $canvassingRequest->created_at)->format('M j, Y g:i A') }}</span>
                            <strong>Request generated</strong>
                            <p>Prepared by {{ $canvassingRequest->requester->name }}. Request and canvassing forms are ready.</p>
                        </li>
                        @if ($canvassingRequest->sent_at)
                            <li class="is-submitted">
                                <span class="when">{{ $canvassingRequest->sent_at->format('M j, Y g:i A') }}</span>
                                <strong>Sent to three suppliers</strong>
                                <p>RFQ letters generated for {{ $canvassingRequest->rfqs->count() }} suppliers.</p>
                            </li>
                        @endif
                        @if ($canvassingRequest->quotations_received_at)
                            <li class="is-approved">
                                <span class="when">{{ $canvassingRequest->quotations_received_at->format('M j, Y g:i A') }}</span>
                                <strong>All quotations received</strong>
                                <p>Quotation comparison is ready for the employee.</p>
                            </li>
                        @endif
                        @if ($canvassingRequest->report_generated_at)
                            <li>
                                <span class="when">{{ $canvassingRequest->report_generated_at->format('M j, Y g:i A') }}</span>
                                <strong>Final report generated</strong>
                                <p>{{ $canvassingRequest->report_no }}</p>
                            </li>
                        @endif
                        @if ($canvassingRequest->report_submitted_at)
                            <li class="is-submitted">
                                <span class="when">{{ $canvassingRequest->report_submitted_at->format('M j, Y g:i A') }}</span>
                                <strong>Report completed</strong>
                                <p>The canvassing report was marked as completed.</p>
                            </li>
                        @endif
                        @if ($canvassingRequest->status === \App\Enums\CanvassingStatus::Completed)
                            <li class="is-approved">
                                <span class="when">{{ $canvassingRequest->report_submitted_at?->format('M j, Y g:i A') }}</span>
                                <strong>Completed</strong>
                                <p>Final supplier recommendation completed.</p>
                            </li>
                        @endif
                    </ul>
                </div>
            </section>

        </aside>
    </div>
@endsection
