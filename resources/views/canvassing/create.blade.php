@extends('layouts.app')

@section('title', 'New Canvassing Request')

@section('actions')
    <a class="btn btn-outline" href="{{ route('canvassing.index') }}">Back to requests</a>
@endsection

@section('content')
    @php
        $items = old('items', [['name' => '', 'category' => '', 'quantity' => 1, 'unit' => 'piece', 'specifications' => '']]);
    @endphp

    <form method="POST" action="{{ route('canvassing.store') }}" id="canvassingForm">
        @csrf

        <div class="split">
            <div class="stack">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2>Request details</h2>
                            <p>The request form and canvassing form will be generated from these details.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="field">
                            <label for="purpose">Purpose of canvassing</label>
                            <textarea class="textarea" id="purpose" name="purpose" rows="4" required maxlength="2000" placeholder="Explain why these items are needed and how the prices will be used.">{{ old('purpose') }}</textarea>
                            <p class="hint">This purpose appears in the generated request and canvassing forms.</p>
                        </div>

                        <div class="field mt-2">
                            <label for="requesting_budget">Requesting budget for canvassing ({{ config('canvass.currency_symbol', '₱') }})</label>
                            <input
                                class="input"
                                type="number"
                                id="requesting_budget"
                                name="requesting_budget"
                                value="{{ old('requesting_budget') }}"
                                min="0.01"
                                step="0.01"
                                required
                                placeholder="0.00"
                            >
                            <p class="hint">The total amount requested for these items. It appears on the request form and is compared with the final selected total.</p>
                            @error('requesting_budget')
                                <p class="hint is-warn">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2>Requested items</h2>
                            <p>Add every product you want suppliers to quote.</p>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary" data-add-item>Add another item</button>
                    </div>
                    <div class="card-body stack" id="items">
                        @foreach ($items as $index => $item)
                            @include('canvassing._item-row', ['index' => $index, 'item' => $item])
                        @endforeach
                    </div>
                    <div class="card-foot">
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary" name="action" value="generate">Generate</button>
                            <a class="btn btn-ghost" href="{{ route('canvassing.index') }}">Cancel</a>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="stack side-panel">
                <section class="card">
                    <div class="card-head"><h2>How it works</h2></div>
                    <div class="card-body stack-sm">
                        <p class="small muted">1. Build a request with one or more items.</p>
                        <p class="small muted">2. Generate the request form and canvassing form.</p>
                        <p class="small muted">3. Choose exactly three active suppliers.</p>
                        <p class="small muted">4. Suppliers submit quotations through the supplier portal.</p>
                        <p class="small muted">5. Compare prices, select suppliers, and complete the final report.</p>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head"><h2>Generated forms</h2></div>
                    <div class="card-body stack-sm">
                        <p class="small muted">The system creates a printable request form and a canvassing sheet with the organization profile, reference number, date, purpose, and complete item list.</p>
                        <p class="small muted">You can preview, print, or download the PDFs after generating the request.</p>
                    </div>
                </section>
            </aside>
        </div>
    </form>

    <datalist id="unit-options">
        <option value="piece">
        <option value="unit">
        <option value="box">
        <option value="pack">
        <option value="ream">
        <option value="roll">
        <option value="set">
        <option value="pair">
        <option value="bottle">
        <option value="can">
        <option value="case">
        <option value="kit">
        <option value="square foot">
    </datalist>

    <script type="application/json" id="item-catalog">@json($catalog)</script>

    <template id="item-template">
        @include('canvassing._item-row', ['index' => '__INDEX__', 'item' => []])
    </template>
@endsection

@push('scripts')
    <script>
        (function () {
            const form = document.getElementById('canvassingForm');
            const container = document.getElementById('items');
            const template = document.getElementById('item-template');
            const addButton = form.querySelector('[data-add-item]');

            function renumber() {
                container.querySelectorAll('[data-item-row]').forEach(function (row, index) {
                    row.querySelector('[data-item-number]').textContent = index + 1;
                });
            }

            addButton.addEventListener('click', function () {
                const index = container.querySelectorAll('[data-item-row]').length;
                const html = template.innerHTML.replaceAll('__INDEX__', index);
                container.insertAdjacentHTML('beforeend', html);
                renumber();
            });

            container.addEventListener('click', function (event) {
                const remove = event.target.closest('[data-remove-item]');
                if (!remove) return;

                if (container.querySelectorAll('[data-item-row]').length <= 1) {
                    window.alert('A canvassing request must contain at least one item.');
                    return;
                }

                remove.closest('[data-item-row]').remove();
                renumber();
            });
        })();
    </script>

    @include('canvassing._item-catalog-scripts')
@endpush
