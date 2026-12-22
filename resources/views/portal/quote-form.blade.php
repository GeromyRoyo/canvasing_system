@extends('layouts.app')

@section('title', $quotation ? 'Update Quotation' : 'Create Quotation')

@section('actions')
    <a class="btn btn-outline" href="{{ route('portal.rfq.show', $rfq) }}">Back to RFQ</a>
@endsection

@section('content')
    <section class="detail-hero">
        <div>
            <div class="row" style="gap:10px;">
                <h2>{{ $quotation ? 'Update your quotation' : 'Prepare your quotation' }}</h2>
                @if ($quotation)
                    <span class="badge {{ $quotation->status->badgeClass() }}">{{ $quotation->status->label() }}</span>
                @endif
            </div>
            <p class="reference mt-1">{{ $rfq->rfq_no }} · Canvassing {{ $rfq->request->reference_no }}</p>
            <p class="muted mt-1">Quote every requested item on or before {{ $rfq->deadline->format('F j, Y') }}. You may save a draft and finish later. Only items similar to each requested item from your inventory can be offered.</p>
        </div>
        <div class="actions">
            <span class="badge {{ $rfq->status->badgeClass() }}">{{ $rfq->status->label() }}</span>
        </div>
    </section>

    @if ($quotation?->isSubmitted())
        <div class="alert alert-info">
            <div>Your quotation has already been submitted. Saving again will replace the prices seen by the organization until the deadline.</div>
        </div>
    @endif

    <form method="POST" action="{{ route('portal.quote.save', $rfq) }}" enctype="multipart/form-data" id="quoteForm">
        @csrf
        <input type="hidden" name="action" value="save">

        <datalist id="quotation-category-options">
            @foreach ($products->pluck('category')->merge($rfq->request->items->pluck('category'))->filter()->unique()->sort() as $category)
                <option value="{{ $category }}">
            @endforeach
        </datalist>

        <div class="split">
            <div class="stack">
                @foreach ($rfq->request->items as $index => $item)
                    @php
                        $quoteItem = $quoted->get($item->id);
                        $prefix = 'items.'.$item->id.'.';
                        $namePrefix = 'items['.$item->id.']';
                        $selectedProduct = old($prefix.'supplier_product_id', $quoteItem?->supplier_product_id);
                        $similarProducts = $similarProductsByItem[$item->id] ?? collect();
                    @endphp

                    <section class="card" data-quote-item data-request-quantity="{{ (float) $item->quantity }}">
                        <div class="card-head">
                            <div>
                                <h2>Item {{ $index + 1 }}: {{ $item->name }}</h2>
                                <p>
                                    Requested: <strong>{{ $item->quantityLabel() }} {{ $item->unit }}</strong>
                                    @if ($item->specifications)
                                        · {{ \Illuminate\Support\Str::limit($item->specifications, 120) }}
                                    @endif
                                </p>
                            </div>
                            <span class="badge badge-draft">{{ $item->category ?: 'Requested item' }}</span>
                        </div>

                        <div class="card-body">
                            @if ($item->specifications)
                                <div class="callout small muted mb-2">
                                    <p><strong>Specifications:</strong> {{ $item->specifications }}</p>
                                </div>
                            @endif

                            <div class="grid grid-2">
                                <div class="field" style="grid-column:1/-1;">
                                    <label for="product-{{ $item->id }}">Suggested item from your inventory similar to “{{ $item->name }}”</label>
                                    <select class="select" id="product-{{ $item->id }}" name="{{ $namePrefix }}[supplier_product_id]" data-product-select @disabled($similarProducts->isEmpty())>
                                        <option value="">— Select a similar item —</option>
                                        @foreach ($similarProducts as $product)
                                            <option
                                                value="{{ $product->id }}"
                                                data-name="{{ $product->name }}"
                                                data-category="{{ $product->category }}"
                                                data-brand="{{ $product->brand }}"
                                                data-model="{{ $product->model }}"
                                                data-description="{{ $product->description }}"
                                                data-specifications="{{ $product->specifications }}"
                                                data-price="{{ number_format((float) $product->unit_price, 2, '.', '') }}"
                                                data-stock="{{ (int) $product->stock_quantity }}"
                                                @selected((string) $selectedProduct === (string) $product->id)
                                            >{{ $product->name }}{{ $product->brand ? ' · '.$product->brand : '' }}{{ $product->model ? ' · '.$product->model : '' }} · {{ \App\Support\Money::format($product->unit_price) }} · Stock: {{ number_format($product->stock_quantity) }} {{ $product->unit }}</option>
                                        @endforeach
                                    </select>
                                    @error($prefix.'supplier_product_id')
                                        <p class="hint is-warn">{{ $message }}</p>
                                    @enderror
                                    @if ($similarProducts->isEmpty())
                                        <p class="hint is-warn">No similar item in your inventory matches this requested item.</p>
                                    @else
                                        <p class="hint">Only items similar to the requested item are listed, with their brand and price from your inventory. Brand, model, category, specifications, and unit price are filled automatically from the selected item. Available quantity is taken automatically from your inventory stock.</p>
                                    @endif
                                </div>

                                <div class="field" style="grid-column:1/-1;">
                                    <label for="product-name-{{ $item->id }}">Product offered</label>
                                    <input
                                        class="input"
                                        type="text"
                                        id="product-name-{{ $item->id }}"
                                        name="{{ $namePrefix }}[product_name]"
                                        value="{{ old($prefix.'product_name', $quoteItem?->product_name ?? $item->name) }}"
                                        required
                                        readonly
                                        maxlength="255"
                                        data-product-name
                                    >
                                    @error($prefix.'product_name')
                                        <p class="hint is-warn">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="field">
                                    <label for="category-{{ $item->id }}">Category offered</label>
                                    <input
                                        class="input"
                                        type="text"
                                        id="category-{{ $item->id }}"
                                        name="{{ $namePrefix }}[category]"
                                        value="{{ old($prefix.'category', $quoteItem?->category ?? $item->category) }}"
                                        list="quotation-category-options"
                                        readonly
                                        maxlength="150"
                                        placeholder="e.g. Paper Products"
                                        data-product-category
                                    >
                                </div>

                                <div class="field">
                                    <label for="brand-{{ $item->id }}">Brand</label>
                                    <input class="input" type="text" id="brand-{{ $item->id }}" name="{{ $namePrefix }}[brand]" value="{{ old($prefix.'brand', $quoteItem?->brand) }}" maxlength="150" readonly data-product-brand>
                                </div>

                                <div class="field">
                                    <label for="model-{{ $item->id }}">Model</label>
                                    <input class="input" type="text" id="model-{{ $item->id }}" name="{{ $namePrefix }}[model]" value="{{ old($prefix.'model', $quoteItem?->model) }}" maxlength="150" readonly data-product-model>
                                </div>

                                <div class="field">
                                    <label for="unit-price-{{ $item->id }}">Unit price ({{ config('canvass.currency_symbol', '₱') }})</label>
                                    <input
                                        class="input"
                                        type="number"
                                        id="unit-price-{{ $item->id }}"
                                        name="{{ $namePrefix }}[unit_price]"
                                        value="{{ old($prefix.'unit_price', $quoteItem?->unit_price ?? '0.00') }}"
                                        min="0"
                                        step="0.01"
                                        required
                                        readonly
                                        data-unit-price
                                    >
                                    @error($prefix.'unit_price')
                                        <p class="hint is-warn">{{ $message }}</p>
                                    @enderror
                                    <p class="hint">Auto-filled from your inventory price when an item is selected. Requested: {{ $item->quantityLabel() }} {{ $item->unit }}.</p>
                                </div>

                                <div class="field" style="grid-column:1/-1;">
                                    <label for="description-{{ $item->id }}">Product description</label>
                                    <textarea class="textarea" id="description-{{ $item->id }}" name="{{ $namePrefix }}[description]" rows="2" maxlength="2000" data-product-description>{{ old($prefix.'description', $quoteItem?->description) }}</textarea>
                                </div>

                                <div class="field" style="grid-column:1/-1;">
                                    <label for="specifications-{{ $item->id }}">Specifications offered</label>
                                    <textarea class="textarea" id="specifications-{{ $item->id }}" name="{{ $namePrefix }}[specifications]" rows="2" maxlength="2000" data-product-specifications>{{ old($prefix.'specifications', $quoteItem?->specifications) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </section>
                @endforeach

                <section class="card">
                    <div class="card-body">
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary" name="action" value="submit">Submit</button>
                            <a class="btn btn-ghost" href="{{ route('portal.rfq.show', $rfq) }}">Cancel</a>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="stack side-panel">
                <section class="card">
                    <div class="card-head"><h2>Quotation summary</h2></div>
                    <div class="card-body">
                        <div class="price-box is-best" style="margin-bottom:14px;">
                            <div class="label">Estimated total</div>
                            <div class="value" style="font-size:24px;" data-quote-total>{{ config('canvass.currency_symbol', '₱') }}0.00</div>
                        </div>
                        <dl class="kv">
                            <div>
                                <dt>Supplier</dt>
                                <dd>{{ $supplier->name }}</dd>
                            </div>
                            <div>
                                <dt>RFQ number</dt>
                                <dd class="mono">{{ $rfq->rfq_no }}</dd>
                            </div>
                            <div>
                                <dt>Requested items</dt>
                                <dd>{{ $rfq->request->items->count() }}</dd>
                            </div>
                            <div>
                                <dt>Deadline</dt>
                                <dd>{{ $rfq->deadline->format('M j, Y') }}</dd>
                            </div>
                            <div>
                                <dt>Status</dt>
                                <dd>{{ $quotation?->status->label() ?? 'Not started' }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head"><h2>Before you submit</h2></div>
                    <div class="card-body stack-sm">
                        <p class="small muted">Quote every requested item. Items without a price cannot be submitted.</p>
                        <p class="small muted">Available quantity is taken automatically from your inventory stock for the selected item.</p>
                        <p class="small muted">You can only offer items from your inventory that are similar to the requested item — no other items.</p>
                        <p class="small muted">You can still update your quotation until {{ $rfq->deadline->format('F j, Y') }}.</p>
                    </div>
                </section>
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            const form = document.getElementById('quoteForm');
            if (!form) return;

            const currency = @json(config('canvass.currency_symbol', '₱'));
            const rows = Array.from(form.querySelectorAll('[data-quote-item]'));

            function money(value) {
                const amount = Number.isFinite(value) ? value : 0;
                return currency + amount.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function refreshRow(row) {
                const priceInput = row.querySelector('[data-unit-price]');
                const quantity = parseFloat(row.dataset.requestQuantity || '0');
                const price = parseFloat(priceInput.value || '0');
                const total = (Number.isFinite(price) ? price : 0) * (Number.isFinite(quantity) ? quantity : 0);
                return total;
            }

            function refreshTotal() {
                const total = rows.reduce(function (sum, row) {
                    return sum + refreshRow(row);
                }, 0);

                form.querySelectorAll('[data-quote-total]').forEach(function (el) {
                    el.textContent = money(total);
                });
            }

            function fillFromProduct(select, row) {
                const option = select.options[select.selectedIndex];
                if (!option || !option.value) return;

                const map = {
                    '[data-product-name]': 'name',
                    '[data-product-category]': 'category',
                    '[data-product-brand]': 'brand',
                    '[data-product-model]': 'model',
                    '[data-product-description]': 'description',
                    '[data-product-specifications]': 'specifications',
                    '[data-unit-price]': 'unitPrice',
                };

                Object.keys(map).forEach(function (selector) {
                    const field = row.querySelector(selector);
                    if (!field) return;

                    const key = map[selector];
                    let value = '';

                    if (key === 'unitPrice') {
                        value = option.dataset.price || '0.00';
                    } else if (key === 'name') {
                        value = option.dataset.name || '';
                    } else if (key === 'category') {
                        value = option.dataset.category || '';
                    } else if (key === 'description') {
                        value = option.dataset.description || '';
                    } else if (key === 'specifications') {
                        value = option.dataset.specifications || '';
                    } else if (key === 'brand') {
                        value = option.dataset.brand || '';
                    } else if (key === 'model') {
                        value = option.dataset.model || '';
                    }

                    field.value = value;
                });
            }

            rows.forEach(function (row) {
                const select = row.querySelector('[data-product-select]');
                if (select && select.value) {
                    fillFromProduct(select, row);
                }
            });

            form.addEventListener('change', function (event) {
                const select = event.target.closest('[data-product-select]');
                if (select) {
                    fillFromProduct(select, select.closest('[data-quote-item]'));
                    refreshTotal();
                    return;
                }

                if (event.target.closest('[data-unit-price]')) {
                    refreshTotal();
                }
            });

            form.addEventListener('input', function (event) {
                if (event.target.closest('[data-unit-price]')) {
                    refreshTotal();
                }
            });

            refreshTotal();
        })();
    </script>
@endpush
