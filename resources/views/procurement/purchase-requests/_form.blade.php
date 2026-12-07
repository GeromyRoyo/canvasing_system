@php
    $isEdit = isset($purchase_request);
    $rows = old('items', $isEdit ? $purchase_request->items->toArray() : []);
    if ($rows === []) {
        $rows = [['item_name' => '', 'quantity' => 1, 'unit' => '', 'estimated_unit_price' => 0]];
    }
@endphp

<form method="POST" action="{{ $isEdit ? route('purchase-requests.update', $purchase_request) : route('purchase-requests.store') }}">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $isEdit ? 'Edit '.$purchase_request->number : 'New purchase request' }}</h2>
                <p>Add every item with its quantity, unit and estimated unit price.</p>
            </div>
        </div>

        <div class="card-body stack">
            <div class="grid grid-2">
                <div class="field">
                    <label for="department_id">Department</label>
                    <select class="select" id="department_id" name="department_id" required>
                        <option value="">Choose a department…</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(old('department_id', $isEdit ? $purchase_request->department_id : '') == $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="budget_id">Budget (optional)</label>
                    <select class="select" id="budget_id" name="budget_id">
                        <option value="">No specific budget</option>
                        @foreach ($budgets as $budget)
                            <option value="{{ $budget->id }}" @selected(old('budget_id', $isEdit ? $purchase_request->budget_id : '') == $budget->id)>
                                {{ $budget->code }} &middot; {{ $budget->fiscal_year }} &middot; {{ App\Support\Money::format($budget->remainingAmount()) }} available
                            </option>
                        @endforeach
                    </select>
                    <p class="hint">The estimated total cannot exceed the remaining budget when submitted.</p>
                </div>
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="purpose">Purpose</label>
                    <input class="input" type="text" id="purpose" name="purpose"
                        value="{{ old('purpose', $isEdit ? $purchase_request->purpose : '') }}"
                        placeholder="e.g. Supplies for the finance office" required>
                </div>

                <div class="field">
                    <label for="required_date">Required delivery date</label>
                    <input class="input" type="date" id="required_date" name="required_date"
                        value="{{ old('required_date', $isEdit ? optional($purchase_request->required_date)->format('Y-m-d') : '') }}">
                </div>
            </div>

            <div class="field">
                <label for="justification">Justification (optional)</label>
                <textarea class="textarea" id="justification" name="justification" rows="3"
                    placeholder="Why these items are needed">{{ old('justification', $isEdit ? $purchase_request->justification : '') }}</textarea>
            </div>

            <div class="field">
                <div class="row-between">
                    <label>Items to request</label>
                    <button type="button" class="btn btn-sm btn-outline" id="addPrItem">+ Add item</button>
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Description &amp; specifications</th>
                                <th>Category</th>
                                <th>Qty</th>
                                <th>Unit</th>
                                <th>Est. unit price</th>
                                <th>Line total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="prItemsBody">
                            @foreach ($rows as $index => $row)
                                @include('procurement.purchase-requests._item-row', ['index' => $index, 'row' => $row])
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <template id="prItemTemplate">
                    @include('procurement.purchase-requests._item-row', ['index' => '__INDEX__', 'row' => []])
                </template>
            </div>

            <div class="row-between">
                <span class="muted small">Estimated total</span>
                <strong id="prTotal">{{ App\Support\Money::format(0) }}</strong>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ $isEdit ? 'Save changes' : 'Save draft' }}</button>
                <a class="btn btn-ghost" href="{{ $isEdit ? route('purchase-requests.show', $purchase_request) : route('purchase-requests.index') }}">Cancel</a>
            </div>
        </div>
    </div>
</form>

@push('scripts')
    <script>
        (function () {
            const body = document.getElementById('prItemsBody');
            const template = document.getElementById('prItemTemplate');
            const addButton = document.getElementById('addPrItem');
            const totalEl = document.getElementById('prTotal');
            const currency = @json(config('canvass.currency_symbol'));
            let nextIndex = body.querySelectorAll('.pr-item-row').length;

            function money(value) {
                return currency + Number(value || 0).toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function updateRow(row) {
                const quantity = parseFloat(row.querySelector('.pr-qty')?.value || '0');
                const price = parseFloat(row.querySelector('.pr-price')?.value || '0');
                row.querySelector('.pr-line-total').textContent = money(quantity * price);
            }

            function updateTotal() {
                let total = 0;

                body.querySelectorAll('.pr-item-row').forEach(function (row) {
                    const quantity = parseFloat(row.querySelector('.pr-qty')?.value || '0');
                    const price = parseFloat(row.querySelector('.pr-price')?.value || '0');
                    total += quantity * price;
                });

                totalEl.textContent = money(total);
            }

            body.addEventListener('input', function (event) {
                const row = event.target.closest('.pr-item-row');
                if (row) {
                    updateRow(row);
                    updateTotal();
                }
            });

            body.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-pr-item');

                if (button) {
                    const rows = body.querySelectorAll('.pr-item-row');
                    if (rows.length > 1) {
                        button.closest('.pr-item-row').remove();
                        updateTotal();
                    }
                }
            });

            addButton.addEventListener('click', function () {
                const html = template.innerHTML.replaceAll('__INDEX__', nextIndex++);
                body.insertAdjacentHTML('beforeend', html);
                const row = body.lastElementChild;
                updateRow(row);
                row.querySelector('input')?.focus();
            });

            updateTotal();
        })();
    </script>
@endpush
