@extends('layouts.app')

@section('title', 'Quotation Comparison')

@section('actions')
    <a class="btn btn-outline" href="{{ route('canvassing.show', $canvassingRequest) }}">Back to request</a>
    @if ($canvassingRequest->selections->isNotEmpty())
        <a class="btn btn-primary" href="{{ route('canvassing.report', $canvassingRequest) }}">Final report</a>
    @endif
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>Compare supplier quotations</h2>
            <p>Reference <span class="mono">{{ $canvassingRequest->reference_no }}</span> · {{ $canvassingRequest->items->count() }} items · {{ $rfqs->count() }} participating suppliers.</p>
        </div>
        @include('partials.status-badge', ['status' => $canvassingRequest->status])
    </div>

    <div class="alert alert-info">
        <div>
            <strong>The system does not choose the cheapest supplier automatically.</strong>
            Lowest comparable prices are highlighted to support your decision. You must choose a supplier for every item.
            If you choose a supplier that is not the lowest comparable price, you must provide a reason.
        </div>
    </div>

    <section class="price-highlight">
        <div class="price-box is-best">
            <div class="label">Selected total</div>
            <div class="value" data-selected-total>{{ \App\Support\Money::format($canvassingRequest->selections->sum('total_price')) }}</div>
            <div class="small muted"><span data-selected-count>{{ $canvassingRequest->selections->count() }}</span> of {{ $canvassingRequest->items->count() }} items selected</div>
            @if ($canvassingRequest->requesting_budget !== null)
                @php
                    $initialBalance = (float) $canvassingRequest->requesting_budget - $canvassingRequest->selections->sum('total_price');
                @endphp
                <div class="small muted" data-budget-note data-budget="{{ (float) $canvassingRequest->requesting_budget }}">
                    Budget {{ \App\Support\Money::format($canvassingRequest->requesting_budget) }} ·
                    <span data-budget-balance class="{{ $initialBalance < 0 ? 'text-danger' : 'text-success' }}">{{ $initialBalance < 0 ? \App\Support\Money::format(abs($initialBalance)).' over' : \App\Support\Money::format($initialBalance).' left' }}</span>
                </div>
            @endif
        </div>
        @foreach ($rfqs as $rfq)
            @php
                $rfqTotal = $rfq->quotation?->items->sum('total_price') ?? 0;
            @endphp
            <div class="price-box">
                <div class="label">{{ \Illuminate\Support\Str::limit($rfq->supplier->name, 30) }}</div>
                <div class="value" style="font-size:16px;">{{ $rfq->quotation ? \App\Support\Money::format($rfqTotal) : 'No quotation' }}</div>
            </div>
        @endforeach
    </section>

    @if ($canSelect)
        <section class="card">
            <div class="card-head">
                <div>
                    <h2>Quick selection</h2>
                    <p>Choose one supplier for the entire request, or select different suppliers per item below.</p>
                </div>
            </div>
            <div class="card-body">
                <div class="field-row">
                    <div class="field">
                        <label for="bulkSupplier">Apply one supplier to all items</label>
                        <select class="select" id="bulkSupplier">
                            <option value="">Choose a supplier…</option>
                            @foreach ($rfqs as $rfq)
                                <option value="{{ $rfq->supplier_id }}">{{ $rfq->supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-outline" type="button" id="applyBulk">Apply to all items</button>
                    <p class="hint" style="max-width:360px;">Unavailable supplier lines will not be applied. You can still override every item individually.</p>
                </div>
            </div>
        </section>
    @endif

    <form method="POST" action="{{ route('canvassing.selections.store', $canvassingRequest) }}" id="selectionForm">
        @csrf

        @foreach ($comparison as $comparisonItem)
            @php
                $requestItem = $comparisonItem['request_item'];
                $selection = $comparisonItem['selection'];
                $lowest = $comparisonItem['lowest'];
                $highest = $comparisonItem['highest'];
            @endphp

            <section class="card" data-comparison-item data-lowest="{{ $lowest ?? 0 }}">
                <div class="card-head">
                    <div>
                        <h2>{{ $requestItem->name }}</h2>
                        <p>{{ $requestItem->quantityLabel() }} {{ $requestItem->unit }} · {{ $requestItem->category ?: 'Uncategorized' }}</p>
                    </div>
                    @if ($selection)
                        <span class="badge badge-approved">Selected: {{ $selection->supplier?->name }}</span>
                    @else
                        <span class="badge badge-draft">Not selected</span>
                    @endif
                </div>

                <div class="table-wrap">
                    <table class="table comparison-table">
                        <thead>
                            <tr>
                                <th style="width:18%;">Information</th>
                                @foreach ($rfqs as $rfq)
                                    <th>{{ $rfq->supplier->name }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th>Item name</th>
                                @foreach ($comparisonItem['columns'] as $column)
                                    <td>
                                        @if ($column['item'])
                                            <strong>{{ $column['item']->product_name }}</strong>
                                            @if ($column['item']->is_alternative)
                                                <div><span class="badge badge-submitted">Alternative / equivalent</span></div>
                                            @endif
                                        @else
                                            <span class="muted small">No quotation line</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <th>Category offered</th>
                                @foreach ($comparisonItem['columns'] as $column)
                                    <td class="small">{{ $column['item']?->category ?: '—' }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th>Brand and model</th>
                                @foreach ($comparisonItem['columns'] as $column)
                                    <td>{{ $column['item'] ? trim(($column['item']->brand ?: '—').' '.($column['item']->model ?: '')) : '—' }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th>Specifications</th>
                                @foreach ($comparisonItem['columns'] as $column)
                                    <td class="small">{{ $column['item']?->specifications ?: '—' }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th>Quantity</th>
                                @foreach ($comparisonItem['columns'] as $column)
                                    <td>{{ $requestItem->quantityLabel() }} {{ $requestItem->unit }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th>Unit price</th>
                                @foreach ($comparisonItem['columns'] as $column)
                                    @php($price = $column['item'] ? (float) $column['item']->unit_price : null)
                                    @php($isLowest = $column['available'] && $lowest !== null && abs($price - $lowest) < 0.005)
                                    @php($isHighest = $column['available'] && $highest !== null && $highest > $lowest && abs($price - $highest) < 0.005)
                                    <td class="price-cell {{ $isLowest ? 'is-best' : ($isHighest ? 'is-worst' : '') }}">
                                        @if ($column['item'])
                                            {{ \App\Support\Money::format($column['item']->unit_price) }}
                                            @if ($isLowest)
                                                <span class="badge badge-approved">Lowest</span>
                                            @elseif ($isHighest)
                                                <span class="badge badge-rejected">Highest</span>
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <th>Total price</th>
                                @foreach ($comparisonItem['columns'] as $column)
                                    <td class="price-cell">{{ $column['item'] ? \App\Support\Money::format($column['item']->total_price) : '—' }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th>Availability</th>
                                @foreach ($comparisonItem['columns'] as $column)
                                    <td>
                                        @if ($column['item'])
                                            <span class="{{ $column['available'] ? 'text-success' : 'text-danger' }}">{{ $column['item']->availabilityLabel() }}</span>
                                        @else
                                            <span class="muted small">Not quoted</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <th>Delivery time</th>
                                @foreach ($comparisonItem['columns'] as $column)
                                    <td>{{ $column['item']?->delivery_time ?: '—' }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th>Remarks</th>
                                @foreach ($comparisonItem['columns'] as $column)
                                    <td class="small muted">{{ $column['item']?->remarks ?: '—' }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th>Select supplier</th>
                                @foreach ($comparisonItem['columns'] as $column)
                                    <td>
                                        @if ($column['item'] && $column['available'])
                                            <label class="checkbox-line">
                                                <input
                                                    type="radio"
                                                    name="selections[{{ $requestItem->id }}][quotation_item_id]"
                                                    value="{{ $column['item']->id }}"
                                                    data-select-item
                                                    data-supplier-id="{{ $column['rfq']->supplier_id }}"
                                                    data-price="{{ (float) $column['item']->unit_price }}"
                                                    data-total="{{ (float) $column['item']->total_price }}"
                                                    @checked((int) old('selections.'.$requestItem->id.'.quotation_item_id', $selection?->supplier_quotation_item_id) === (int) $column['item']->id)
                                                    @disabled(! $canSelect)
                                                >
                                                Select {{ $column['rfq']->supplier?->name ?? '' }}
                                            </label>
                                        @else
                                            <span class="small text-danger">Unavailable</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="card-body" style="border-top:1px solid var(--line);">
                    <div class="field">
                        <label for="reason-{{ $requestItem->id }}">Reason for supplier selection (required if not the lowest comparable price)</label>
                        <textarea
                            class="textarea"
                            id="reason-{{ $requestItem->id }}"
                            name="selections[{{ $requestItem->id }}][reason]"
                            rows="2"
                            maxlength="2000"
                            data-reason
                            placeholder="Explain why this supplier is preferred despite not offering the lowest price."
                        >{{ old('selections.'.$requestItem->id.'.reason', $selection?->selection_reason) }}</textarea>
                        <p class="hint" data-reason-hint>
                            @if ($selection)
                                {{ $selection->is_lowest ? 'Selected at the lowest comparable price.' : 'A reason was recorded for this selection.' }}
                            @else
                                A reason is required only when the selected line is not the lowest comparable price.
                            @endif
                        </p>
                        <p class="small">Selected line total: <strong data-item-selected-total>{{ $selection ? \App\Support\Money::format($selection->total_price) : '—' }}</strong></p>
                    </div>
                </div>
            </section>
        @endforeach

        @if ($canSelect)
            <div class="card">
                <div class="card-body">
                    <div class="form-actions">
                        <button class="btn btn-primary btn-lg" type="submit">Save selections and generate report</button>
                        <a class="btn btn-ghost" href="{{ route('canvassing.show', $canvassingRequest) }}">Cancel</a>
                    </div>
                    <p class="hint mt-2">The final report will be generated automatically. You can review it before marking it as completed.</p>
                </div>
            </div>
        @else
            <div class="alert alert-warning">
                <div>This comparison is read-only because the report has already been submitted or completed.</div>
            </div>
        @endif
    </form>
@endsection

@push('head')
    <style>
        .comparison-table { table-layout: fixed; }
        .comparison-table th,
        .comparison-table td { vertical-align: top; overflow-wrap: anywhere; }
        .price-cell.is-worst { background: #fef2f2; color: #b91c1c; }
    </style>
@endpush

@push('scripts')
    @if ($canSelect)
        <script>
            (function () {
                const form = document.getElementById('selectionForm');
                const selects = Array.from(form.querySelectorAll('[data-select-item]'));
                const blocks = Array.from(form.querySelectorAll('[data-comparison-item]'));
                const bulkSupplier = document.getElementById('bulkSupplier');
                const currency = @json(config('canvass.currency_symbol', '₱'));
                const budget = @json($canvassingRequest->requesting_budget !== null ? (float) $canvassingRequest->requesting_budget : null);
                const totalTarget = document.querySelector('[data-selected-total]');
                const countTarget = document.querySelector('[data-selected-count]');
                const balanceTarget = document.querySelector('[data-budget-balance]');

                function money(value) {
                    return currency + Number(value || 0).toLocaleString('en-PH', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }

                function refreshSummary() {
                    let total = 0;
                    let count = 0;

                    blocks.forEach(function (block) {
                        const checked = block.querySelector('[data-select-item]:checked');
                        const lineTarget = block.querySelector('[data-item-selected-total]');

                        if (checked) {
                            total += parseFloat(checked.dataset.total || '0');
                            count += 1;
                            if (lineTarget) lineTarget.textContent = money(checked.dataset.total || 0);
                        } else if (lineTarget) {
                            lineTarget.textContent = '—';
                        }
                    });

                    if (totalTarget) totalTarget.textContent = money(total);
                    if (countTarget) countTarget.textContent = count;

                    if (balanceTarget && budget !== null) {
                        const balance = budget - total;
                        balanceTarget.textContent = balance < 0
                            ? money(Math.abs(balance)) + ' over'
                            : money(balance) + ' left';
                        balanceTarget.classList.toggle('text-danger', balance < 0);
                        balanceTarget.classList.toggle('text-success', balance >= 0);
                    }
                }

                function syncItem(radio) {
                    const block = radio.closest('[data-comparison-item]');
                    const reason = block.querySelector('[data-reason]');
                    const hint = block.querySelector('[data-reason-hint]');
                    const lowest = parseFloat(block.dataset.lowest || 0);
                    const price = parseFloat(radio.dataset.price || 0);
                    const needsReason = lowest > 0 && price > lowest + 0.005;

                    reason.required = needsReason;
                    hint.classList.toggle('is-warn', needsReason);
                    hint.textContent = needsReason
                        ? 'This supplier is not the lowest comparable price. A reason is required.'
                        : 'This supplier offers the lowest comparable price.';
                }

                selects.forEach(function (radio) {
                    radio.addEventListener('change', function () {
                        if (radio.checked) {
                            syncItem(radio);
                            refreshSummary();
                        }
                    });

                    if (radio.checked) syncItem(radio);
                });

                document.getElementById('applyBulk').addEventListener('click', function () {
                    const supplierId = bulkSupplier.value;

                    if (!supplierId) {
                        window.alert('Choose a supplier first.');
                        return;
                    }

                    form.querySelectorAll('[data-comparison-item]').forEach(function (block) {
                        const option = Array.from(block.querySelectorAll('[data-select-item]'))
                            .find((radio) => radio.dataset.supplierId === supplierId);

                        if (option) {
                            option.checked = true;
                            syncItem(option);
                        }
                    });

                    refreshSummary();
                });

                refreshSummary();
            })();
        </script>
    @endif
@endpush
