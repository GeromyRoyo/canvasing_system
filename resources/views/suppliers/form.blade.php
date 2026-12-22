@extends('layouts.app')

@section('title', $supplier ? 'Edit Supplier' : 'Add Supplier')

@section('actions')
    <a class="btn btn-outline" href="{{ $canvassingRequest ? route('canvassing.suppliers', $canvassingRequest) : ($supplier ? route('suppliers.show', $supplier) : route('suppliers.index')) }}">Back</a>
@endsection

@section('content')
    <form method="POST" action="{{ $supplier ? route('suppliers.update', $supplier) : route('suppliers.store') }}">
        @csrf
        @if ($supplier)
            @method('PUT')
        @endif
        @if (! $supplier && $canvassingRequest)
            <input type="hidden" name="canvassing_request" value="{{ $canvassingRequest->id }}">
        @endif

        <div class="split">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2>{{ $supplier ? 'Supplier details' : 'Register a supplier' }}</h2>
                        <p>
                            @if ($canvassingRequest)
                                This supplier will be available for {{ $canvassingRequest->reference_no }} after saving.
                            @else
                                {{ $supplier ? 'Update the supplier registry record.' : 'Only active suppliers can be selected for canvassing.' }}
                            @endif
                        </p>
                    </div>
                </div>
                <div class="card-body grid grid-2">
                    <div class="field" style="grid-column:1/-1;">
                        <label for="name">Business / store name</label>
                        <input class="input" type="text" id="name" name="name" value="{{ old('name', $supplier?->name) }}" required maxlength="255">
                    </div>
                    <div class="field">
                        <label for="contact_person">Contact person</label>
                        <input class="input" type="text" id="contact_person" name="contact_person" value="{{ old('contact_person', $supplier?->contact_person) }}" required maxlength="255">
                    </div>
                    <div class="field">
                        <label for="email">Email address</label>
                        <input class="input" type="email" id="email" name="email" value="{{ old('email', $supplier?->email) }}" required maxlength="255">
                    </div>
                    <div class="field">
                        <label for="phone">Contact number</label>
                        <input class="input" type="text" id="phone" name="phone" value="{{ old('phone', $supplier?->phone) }}" required maxlength="40">
                    </div>
                    <div class="field">
                        <label for="status">Supplier status</label>
                        <select class="select" id="status" name="status" required>
                            <option value="active" @selected(old('status', $supplier?->status ?? 'active') === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', $supplier?->status) === 'inactive')>Inactive</option>
                        </select>
                    </div>
                    <div class="field" style="grid-column:1/-1;">
                        <label for="address">Complete address</label>
                        <input class="input" type="text" id="address" name="address" value="{{ old('address', $supplier?->address) }}" required maxlength="255" placeholder="Street, barangay">
                    </div>
                    <div class="field">
                        <label for="city">City</label>
                        <input class="input" type="text" id="city" name="city" value="{{ old('city', $supplier?->city ?? 'Urdaneta City') }}" required maxlength="120">
                    </div>
                    <div class="field">
                        <label for="province">Province</label>
                        <input class="input" type="text" id="province" name="province" value="{{ old('province', $supplier?->province ?? 'Pangasinan') }}" required maxlength="120">
                    </div>
                    <div class="field" style="grid-column:1/-1;">
                        <label for="categories">Product categories</label>
                        @php
                            $defaultCategories = $supplier?->categories;

                            if ($defaultCategories === null && $canvassingRequest) {
                                $defaultCategories = $canvassingRequest->items
                                    ->pluck('category')
                                    ->filter()
                                    ->unique()
                                    ->implode(', ');
                            }
                        @endphp
                        <input class="input" type="text" id="categories" name="categories" value="{{ old('categories', $defaultCategories) }}" maxlength="255" placeholder="Office Supplies, Paper Products, Writing Materials">
                        @if ($canvassingRequest)
                            <p class="hint">Pre-filled with the requested item categories so this supplier aligns with {{ $canvassingRequest->reference_no }}.</p>
                        @endif
                    </div>
                    <div class="field" style="grid-column:1/-1;">
                        <label for="notes">Notes</label>
                        <textarea class="textarea" id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $supplier?->notes) }}</textarea>
                    </div>
                </div>
                <div class="card-foot">
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">{{ $supplier ? 'Save changes' : 'Register supplier' }}</button>
                        <a class="btn btn-ghost" href="{{ $canvassingRequest ? route('canvassing.suppliers', $canvassingRequest) : ($supplier ? route('suppliers.show', $supplier) : route('suppliers.index')) }}">Cancel</a>
                    </div>
                </div>
            </section>

            <aside class="stack side-panel">
                <section class="card">
                    <div class="card-head"><h2>Supplier record rules</h2></div>
                    <div class="card-body stack-sm">
                        <p class="small muted">A supplier code is generated automatically when a record is created.</p>
                        <p class="small muted">Inactive suppliers remain in the registry but cannot be selected for new RFQs.</p>
                        <p class="small muted">Supplier portal accounts are managed separately under User Accounts.</p>
                    </div>
                </section>
            </aside>
        </div>
    </form>
@endsection
