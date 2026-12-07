@php
    $isEdit = isset($rfq);
    $value = fn (string $field, string $default = '') => old($field, $isEdit ? (string) $rfq->{$field} : $default);
    $selectedSuppliers = old('supplier_ids', $isEdit ? $selected : []);
@endphp

<form method="POST" action="{{ $isEdit ? route('rfqs.update', $rfq) : route('rfqs.store') }}">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $isEdit ? 'Edit '.$rfq->number : 'Create Request for Quotation' }}</h2>
                <p>Items are copied automatically from the approved purchase request.</p>
            </div>
        </div>

        <div class="card-body stack">
            @if (! $isEdit)
                <div class="field">
                    <label for="purchase_request_id">Approved purchase request</label>
                    <select class="select" id="purchase_request_id" name="purchase_request_id" required>
                        <option value="">Choose a purchase request…</option>
                        @foreach ($purchaseRequests as $option)
                            <option value="{{ $option->id }}"
                                @selected((int) old('purchase_request_id', $selectedPr ?? 0) === $option->id)>
                                {{ $option->number }} &mdash; {{ $option->purpose }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="grid grid-2">
                <div class="field">
                    <label for="rfq_date">RFQ date</label>
                    <input class="input" type="date" id="rfq_date" name="rfq_date"
                        value="{{ $value('rfq_date', now()->toDateString()) }}" required>
                </div>
                <div class="field">
                    <label for="deadline">Submission deadline</label>
                    <input class="input" type="datetime-local" id="deadline" name="deadline"
                        value="{{ old('deadline', $isEdit ? $rfq->deadline->format('Y-m-d\TH:i') : now()->addDays(5)->format('Y-m-d\TH:i')) }}"
                        required>
                </div>
            </div>

            <div class="field">
                <label for="payment_terms">Payment terms</label>
                <input class="input" type="text" id="payment_terms" name="payment_terms"
                    value="{{ $value('payment_terms') }}" placeholder="e.g. 30 days after delivery">
            </div>

            <div class="field">
                <label for="delivery_requirements">Delivery requirements</label>
                <textarea class="textarea" id="delivery_requirements" name="delivery_requirements" rows="2"
                    placeholder="Delivery address, schedule, packaging…">{{ $value('delivery_requirements') }}</textarea>
            </div>

            <div class="field">
                <label>Invited suppliers</label>
                <p class="hint">Only active, accredited suppliers can be invited.</p>
                <div class="stack-sm">
                    @forelse ($suppliers as $supplier)
                        <label class="check-row">
                            <input type="checkbox" name="supplier_ids[]" value="{{ $supplier->id }}"
                                @checked(in_array($supplier->id, $selectedSuppliers))>
                            <span>
                                <strong>{{ $supplier->business_name }}</strong>
                                <span class="muted small">{{ $supplier->email ?: 'No email on file' }}</span>
                            </span>
                        </label>
                    @empty
                        <p class="muted small">No accredited suppliers yet. Register and accredit one first.</p>
                    @endforelse
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ $isEdit ? 'Save changes' : 'Create RFQ' }}</button>
                <a class="btn btn-ghost"
                    href="{{ $isEdit ? route('rfqs.show', $rfq) : route('rfqs.index') }}">Cancel</a>
            </div>
        </div>
    </div>
</form>
