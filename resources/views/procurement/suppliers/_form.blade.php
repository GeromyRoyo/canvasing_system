@php
    $isEdit = isset($supplier);
    $value = fn (string $field) => old($field, $isEdit ? $supplier->{$field} : '');
    $selectedCategories = old('category_ids', $isEdit ? $supplier->categories->pluck('id')->all() : []);
@endphp

<form method="POST"
    action="{{ $isEdit ? route('suppliers.update', $supplier) : route('suppliers.store') }}"
    enctype="multipart/form-data">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $isEdit ? 'Edit supplier' : 'Register supplier' }}</h2>
                <p>Suppliers start as pending review and can be accredited once documents are verified.</p>
            </div>
        </div>

        <div class="card-body stack">
            <div class="grid grid-2">
                <div class="field">
                    <label for="business_name">Business name</label>
                    <input class="input" type="text" id="business_name" name="business_name"
                        value="{{ $value('business_name') }}" required>
                </div>
                <div class="field">
                    <label for="trade_name">Trade name (optional)</label>
                    <input class="input" type="text" id="trade_name" name="trade_name"
                        value="{{ $value('trade_name') }}">
                </div>
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="registration_no">Business registration no.</label>
                    <input class="input" type="text" id="registration_no" name="registration_no"
                        value="{{ $value('registration_no') }}">
                </div>
                <div class="field">
                    <label for="contact_person">Contact person</label>
                    <input class="input" type="text" id="contact_person" name="contact_person"
                        value="{{ $value('contact_person') }}">
                </div>
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" value="{{ $value('email') }}">
                </div>
                <div class="field">
                    <label for="phone">Phone</label>
                    <input class="input" type="text" id="phone" name="phone" value="{{ $value('phone') }}">
                </div>
            </div>

            <div class="field">
                <label for="address">Business address</label>
                <input class="input" type="text" id="address" name="address" value="{{ $value('address') }}">
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="city">City / Municipality</label>
                    <input class="input" type="text" id="city" name="city" value="{{ $value('city') }}">
                </div>
                <div class="field">
                    <label for="province">Province</label>
                    <input class="input" type="text" id="province" name="province" value="{{ $value('province') }}">
                </div>
            </div>

            <div class="field">
                <label>Supplier categories</label>
                <div class="chip-row">
                    @forelse ($categories as $category)
                        <label class="check-chip">
                            <input type="checkbox" name="category_ids[]" value="{{ $category->id }}"
                                @checked(in_array($category->id, $selectedCategories))>
                            <span>{{ $category->name }}</span>
                        </label>
                    @empty
                        <span class="muted small">No categories yet.</span>
                    @endforelse
                </div>
            </div>

            <div class="field">
                <label for="notes">Notes (optional)</label>
                <textarea class="textarea" id="notes" name="notes" rows="2">{{ $value('notes') }}</textarea>
            </div>

            <div class="field">
                <div class="row-between">
                    <label>Supporting documents</label>
                    <button type="button" class="btn btn-sm btn-outline" id="addSupplierDoc">+ Add document</button>
                </div>
                <p class="hint">
                    PDF, JPG or PNG up to 5 MB each. Use <strong>Available Stock Items</strong> for a product/price list —
                    it can be reviewed and verified by the purchasing office.
                </p>

                <div class="stack-sm" id="supplierDocs">
                    <div class="row supplier-doc-row">
                        <select class="select" name="documents[0][type]">
                            @foreach (App\Support\SupplierDocumentTypes::all() as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                        <input class="input" type="file" name="documents[0][file]" accept=".pdf,.jpg,.jpeg,.png">
                        <button type="button" class="btn btn-sm btn-ghost remove-supplier-doc" aria-label="Remove">&times;</button>
                    </div>
                </div>

                <template id="supplierDocTemplate">
                    <div class="row supplier-doc-row">
                        <select class="select" name="documents[__INDEX__][type]">
                            @foreach (App\Support\SupplierDocumentTypes::all() as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                        <input class="input" type="file" name="documents[__INDEX__][file]" accept=".pdf,.jpg,.jpeg,.png">
                        <button type="button" class="btn btn-sm btn-ghost remove-supplier-doc" aria-label="Remove">&times;</button>
                    </div>
                </template>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ $isEdit ? 'Save changes' : 'Register supplier' }}</button>
                <a class="btn btn-ghost"
                    href="{{ $isEdit ? route('suppliers.show', $supplier) : route('suppliers.index') }}">Cancel</a>
            </div>
        </div>
    </div>
</form>

@push('scripts')
    <script>
        (function () {
            const container = document.getElementById('supplierDocs');
            const template = document.getElementById('supplierDocTemplate');
            let nextIndex = 1;

            document.getElementById('addSupplierDoc').addEventListener('click', function () {
                container.insertAdjacentHTML(
                    'beforeend',
                    template.innerHTML.replaceAll('__INDEX__', nextIndex++),
                );
            });

            container.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-supplier-doc');

                if (button && container.querySelectorAll('.supplier-doc-row').length > 1) {
                    button.closest('.supplier-doc-row').remove();
                }
            });
        })();
    </script>
@endpush
