@php
    $isEdit = isset($quotation);
    $value = fn (string $field, mixed $default = '') => old($field, $isEdit ? $quotation->{$field} : $default);
    $rows = old('items', $isEdit
        ? $quotation->items->map(fn ($item) => [
            'rfq_item_id' => $item->rfq_item_id,
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
            'tax_amount' => $item->tax_amount,
            'specs_offered' => $item->specs_offered,
            'is_compliant' => $item->is_compliant,
        ])->all()
        : $rfq->items->map(fn ($item) => [
            'rfq_item_id' => $item->id,
            'quantity' => $item->quantity,
            'unit_price' => 0,
            'tax_amount' => 0,
            'specs_offered' => null,
            'is_compliant' => true,
        ])->all());
@endphp

<form method="POST"
    action="{{ $isEdit ? route('quotations.update', $quotation) : route('quotations.store', $rfq) }}"
    enctype="multipart/form-data">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $isEdit ? 'Edit '.$quotation->number : 'Encode quotation' }}</h2>
                <p>RFQ {{ $rfq->number }} &middot; deadline {{ $rfq->deadline->format('M d, Y h:i A') }}</p>
            </div>
        </div>

        <div class="card-body stack">
            @if (! $isEdit)
                <div class="field">
                    <label for="supplier_id">Supplier</label>
                    <select class="select" id="supplier_id" name="supplier_id" required>
                        <option value="">Choose an invited supplier…</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((int) old('supplier_id', $selectedSupplier ?? 0) === $supplier->id)>
                                {{ $supplier->business_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="grid grid-2">
                <div class="field">
                    <label for="payment_terms">Payment terms</label>
                    <input class="input" type="text" id="payment_terms" name="payment_terms" value="{{ $value('payment_terms') }}">
                </div>
                <div class="field">
                    <label for="lead_time_days">Delivery lead time (days)</label>
                    <input class="input" type="number" id="lead_time_days" name="lead_time_days"
                        value="{{ $value('lead_time_days') }}" min="0" max="3650">
                </div>
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="validity_date">Quotation validity</label>
                    <input class="input" type="date" id="validity_date" name="validity_date"
                        value="{{ old('validity_date', $isEdit && $quotation->validity_date ? $quotation->validity_date->format('Y-m-d') : '') }}">
                </div>
                <div class="field">
                    <label for="delivery_fee">Delivery fee</label>
                    <input class="input qt-extra" type="number" id="delivery_fee" name="delivery_fee"
                        value="{{ $value('delivery_fee', 0) }}" min="0" step="0.01">
                </div>
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="discount_amount">Discount</label>
                    <input class="input qt-extra" type="number" id="discount_amount" name="discount_amount"
                        value="{{ $value('discount_amount', 0) }}" min="0" step="0.01">
                </div>
                <div class="field">
                    <label for="notes">Notes</label>
                    <input class="input" type="text" id="notes" name="notes" value="{{ $value('notes') }}">
                </div>
            </div>

            <div class="field">
                <label>Quoted items</label>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Unit price</th>
                                <th>Tax</th>
                                <th>Specs offered</th>
                                <th>Compliant</th>
                                <th>Line total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rfq->items as $index => $rfqItem)
                                @php($rowValue = fn (string $field, mixed $default = '') => old("items.{$index}.{$field}", $rows[$index][$field] ?? $default))
                                <tr>
                                    <input type="hidden" name="items[{{ $index }}][rfq_item_id]" value="{{ $rfqItem->id }}">
                                    <td>
                                        <strong>{{ $rfqItem->item_name }}</strong>
                                        <div class="muted small">{{ $rfqItem->specifications ?: 'No specification' }}</div>
                                    </td>
                                    <td><input class="input qt-qty" type="number" name="items[{{ $index }}][quantity]"
                                        value="{{ $rowValue('quantity', $rfqItem->quantity) }}" min="0" step="0.01"></td>
                                    <td><input class="input qt-price" type="number" name="items[{{ $index }}][unit_price]"
                                        value="{{ $rowValue('unit_price', 0) }}" min="0" step="0.01" required></td>
                                    <td><input class="input qt-tax" type="number" name="items[{{ $index }}][tax_amount]"
                                        value="{{ $rowValue('tax_amount', 0) }}" min="0" step="0.01"></td>
                                    <td><input class="input" type="text" name="items[{{ $index }}][specs_offered]"
                                        value="{{ $rowValue('specs_offered') }}"></td>
                                    <td class="text-center">
                                        <input type="hidden" name="items[{{ $index }}][is_compliant]" value="0">
                                        <input type="checkbox" name="items[{{ $index }}][is_compliant]" value="1"
                                            @checked($rowValue('is_compliant', true))>
                                    </td>
                                    <td class="qt-line-total"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="field">
                <div class="row-between">
                    <label>Supporting documents (optional)</label>
                    <button type="button" class="btn btn-sm btn-outline" id="addQuotationDoc">+ Add document</button>
                </div>
                <div class="stack-sm" id="quotationDocs">
                    <div class="row supplier-doc-row">
                        <select class="select" name="documents[0][type]">
                            <option value="Quotation">Quotation</option>
                            <option value="Brochure">Brochure</option>
                            <option value="Other">Other</option>
                        </select>
                        <input class="input" type="file" name="documents[0][file]" accept=".pdf,.jpg,.jpeg,.png">
                        <button type="button" class="btn btn-sm btn-ghost remove-quotation-doc">&times;</button>
                    </div>
                </div>
                <template id="quotationDocTemplate">
                    <div class="row supplier-doc-row">
                        <select class="select" name="documents[__INDEX__][type]">
                            <option value="Quotation">Quotation</option>
                            <option value="Brochure">Brochure</option>
                            <option value="Other">Other</option>
                        </select>
                        <input class="input" type="file" name="documents[__INDEX__][file]" accept=".pdf,.jpg,.jpeg,.png">
                        <button type="button" class="btn btn-sm btn-ghost remove-quotation-doc">&times;</button>
                    </div>
                </template>
            </div>

            <div class="row-between">
                <span class="muted small">Quotation total (items + tax + delivery − discount)</span>
                <strong id="quotationTotal">{{ App\Support\Money::format(0) }}</strong>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ $isEdit ? 'Save changes' : 'Save draft' }}</button>
                <a class="btn btn-ghost" href="{{ route('rfqs.show', $rfq) }}">Cancel</a>
            </div>
        </div>
    </div>
</form>

@push('scripts')
    <script>
        (function () {
            const currency = @json(config('canvass.currency_symbol'));
            const totalEl = document.getElementById('quotationTotal');

            function money(value) {
                return currency + Number(value || 0).toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function refresh() {
                let total = 0;

                document.querySelectorAll('tbody tr').forEach(function (row) {
                    const qty = parseFloat(row.querySelector('.qt-qty')?.value || '0');
                    const price = parseFloat(row.querySelector('.qt-price')?.value || '0');
                    const tax = parseFloat(row.querySelector('.qt-tax')?.value || '0');
                    const line = qty * price + tax;
                    const cell = row.querySelector('.qt-line-total');
                    if (cell) cell.textContent = money(line);
                    total += line;
                });

                total += parseFloat(document.getElementById('delivery_fee')?.value || '0');
                total -= parseFloat(document.getElementById('discount_amount')?.value || '0');
                totalEl.textContent = money(total);
            }

            document.addEventListener('input', refresh);
            refresh();

            const docs = document.getElementById('quotationDocs');
            let next = 1;

            document.getElementById('addQuotationDoc').addEventListener('click', function () {
                docs.insertAdjacentHTML('beforeend', document.getElementById('quotationDocTemplate').innerHTML.replaceAll('__INDEX__', next++));
            });

            docs.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-quotation-doc');
                if (button && docs.querySelectorAll('.supplier-doc-row').length > 1) {
                    button.closest('.supplier-doc-row').remove();
                }
            });
        })();
    </script>
@endpush
