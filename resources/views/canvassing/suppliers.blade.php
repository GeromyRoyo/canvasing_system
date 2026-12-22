@extends('layouts.app')

@section('title', 'Select Suppliers')

@section('actions')
    <a class="btn btn-outline" href="{{ route('canvassing.sheet.pdf', $canvassingRequest) }}">Canvassing sheet PDF</a>
    <a class="btn btn-outline" href="{{ route('suppliers.create', ['canvassing_request' => $canvassingRequest->id]) }}">Register supplier</a>
    <a class="btn btn-outline" href="{{ route('canvassing.show', $canvassingRequest) }}">Back to request</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>Send request to suppliers</h2>
            <p>Reference <span class="mono">{{ $canvassingRequest->reference_no }}</span> · Choose exactly {{ $required }} active suppliers.</p>
        </div>
    </div>

    @if ($alignedSuppliersCount < $required)
        <div class="alert alert-warning">
            <div>
                At least {{ $required }} active suppliers aligned with the requested item categories are required ({{ $alignedSuppliersCount }} found). Use
                <a href="{{ route('suppliers.create', ['canvassing_request' => $canvassingRequest->id]) }}">Register supplier</a>
                to add another aligned supplier, or update supplier categories before sending RFQs.
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('canvassing.suppliers.send', $canvassingRequest) }}" id="supplierForm">
        @csrf

        <div class="split">
            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2>Active suppliers</h2>
                            <p>Only suppliers aligned with the items to canvass can be selected. Each receives a separate formal RFQ letter.</p>
                        </div>
                        <span class="badge badge-featured"><span id="selectedCount">0</span> of {{ $required }} selected</span>
                    </div>
                    <div class="card-body">
                        @php
                            $defaultSupplierIds = $canvassingRequest->rfqs->pluck('supplier_id')->map(fn ($id) => (int) $id)->all();
                            $oldSuppliers = collect(old('supplier_ids', $defaultSupplierIds))->map(fn ($id) => (int) $id)->all();
                        @endphp
                        <div class="store-grid">
                            @foreach ($suppliers as $supplier)
                                @php
                                    $matchedItems = $supplier->matchedItemsFor($canvassingRequest);
                                    $isAligned = $matchedItems->isNotEmpty();
                                    $matchedCategories = $matchedItems->pluck('category')->filter()->unique()->values();
                                    $isChecked = $isAligned && in_array((int) $supplier->id, $oldSuppliers, true);
                                @endphp
                                <label class="store-card {{ $isAligned ? '' : 'is-unaligned' }}" data-supplier-card data-aligned="{{ $isAligned ? '1' : '0' }}">
                                    <input
                                        type="checkbox"
                                        name="supplier_ids[]"
                                        value="{{ $supplier->id }}"
                                        data-supplier-checkbox
                                        data-aligned="{{ $isAligned ? '1' : '0' }}"
                                        @checked($isChecked)
                                        @disabled(! $isAligned)
                                    >
                                    <div class="store-card-head">
                                        <div>
                                            <h3>{{ $supplier->name }}</h3>
                                            <p class="store-address">{{ $supplier->fullAddress() }}</p>
                                        </div>
                                        <span class="pick-indicator">✓</span>
                                    </div>
                                    <div class="item-meta">
                                        <span class="chip">{{ $supplier->code }}</span>
                                        @if ($isAligned)
                                            <span class="badge badge-approved">Aligned · {{ $matchedItems->count() }}/{{ $canvassingRequest->items->count() }} {{ \Illuminate\Support\Str::plural('item', $canvassingRequest->items->count()) }}</span>
                                        @else
                                            <span class="badge badge-neutral">Not aligned</span>
                                        @endif
                                        <span class="chip">{{ $supplier->products_count }} products</span>
                                    </div>
                                    <p class="small muted">Contact: {{ $supplier->contact_person }} · {{ $supplier->phone }}</p>
                                    @if ($isAligned)
                                        <p class="small"><strong>Matches:</strong> {{ $matchedCategories->implode(', ') }}</p>
                                    @else
                                        <p class="small muted">Does not carry the requested item categories ({{ $supplier->categories ?: 'General merchandise' }}).</p>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head"><h2>Quotation deadline</h2></div>
                    <div class="card-body">
                        <div class="grid grid-2">
                            <div class="field">
                                <label for="deadline">Supplier submission deadline</label>
                                <input class="input" type="date" id="deadline" name="deadline" value="{{ old('deadline', now()->addDays(config('canvass.quotation_deadline_days', 7))->toDateString()) }}" min="{{ now()->toDateString() }}" required>
                                <p class="hint">Suppliers cannot submit or update quotations after this date.</p>
                            </div>
                            <div class="field">
                                <label>What happens next</label>
                                <p class="small muted">The request status becomes <strong>Sent to Suppliers</strong>. A separate RFQ number is created for each supplier, and printable PDF letters become available immediately.</p>
                            </div>
                        </div>
                    </div>
                    <div class="card-foot">
                        <div class="form-actions">
                            <button class="btn btn-primary" type="submit" id="sendButton" disabled>Send RFQs to selected suppliers</button>
                            <a class="btn btn-ghost" href="{{ route('canvassing.show', $canvassingRequest) }}">Cancel</a>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="stack side-panel">
                <section class="card">
                    <div class="card-head"><h2>Request summary</h2></div>
                    <div class="card-body stack-sm">
                        <div class="selection-meter">
                            <span>Items to quote</span>
                            <strong>{{ $canvassingRequest->items->count() }}</strong>
                        </div>
                        <div class="stack-sm">
                            @foreach ($canvassingRequest->items as $item)
                                <div class="small">
                                    <strong>{{ $item->name }}</strong>
                                    <span class="muted">· {{ $item->quantityLabel() }} {{ $item->unit }} · {{ $item->category }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="divider"></div>
                        <p class="small muted">{{ $canvassingRequest->purpose }}</p>
                        <div class="divider"></div>
                        <p class="small muted">Only suppliers whose categories or active catalog match the items above can be selected. When quoting, suppliers can only offer items from their own inventory that are similar to the requested items.</p>
                    </div>
                </section>
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            const required = {{ (int) $required }};
            const checkboxes = Array.from(document.querySelectorAll('[data-supplier-checkbox]'));
            const count = document.getElementById('selectedCount');
            const button = document.getElementById('sendButton');

            function sync() {
                const selected = checkboxes.filter((box) => box.checked && box.dataset.aligned === '1');

                checkboxes.forEach(function (box) {
                    const aligned = box.dataset.aligned === '1';
                    if (!aligned) {
                        box.checked = false;
                        box.disabled = true;
                    } else {
                        box.disabled = !box.checked && selected.length >= required;
                    }
                    box.closest('[data-supplier-card]').classList.toggle('is-selected', box.checked);
                });

                count.textContent = selected.length;
                button.disabled = selected.length !== required;
            }

            checkboxes.forEach((box) => box.addEventListener('change', sync));
            sync();
        })();
    </script>
@endpush
