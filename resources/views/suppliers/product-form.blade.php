@extends('layouts.app')

@section('title', $product ? 'Edit Product' : 'Add Product')

@section('actions')
    <a class="btn btn-outline" href="{{ route('suppliers.show', $supplier) }}">Back to supplier</a>
@endsection

@section('content')
    <form method="POST" action="{{ $product ? route('suppliers.products.update', [$supplier, $product]) : route('suppliers.products.store', $supplier) }}">
        @csrf
        @if ($product)
            @method('PUT')
        @endif

        <div class="split">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2>{{ $product ? 'Edit product' : 'New supplier product' }}</h2>
                        <p>{{ $supplier->name }}</p>
                    </div>
                </div>
                <div class="card-body grid grid-2">
                    <div class="field" style="grid-column:1/-1;">
                        <label for="name">Product name</label>
                        <input class="input" type="text" id="name" name="name" value="{{ old('name', $product?->name) }}" required maxlength="255">
                    </div>
                    <div class="field">
                        <label for="category">Category</label>
                        <input class="input" type="text" id="category" name="category" value="{{ old('category', $product?->category) }}" maxlength="150">
                    </div>
                    <div class="field">
                        <label for="unit">Unit</label>
                        <input class="input" type="text" id="unit" name="unit" value="{{ old('unit', $product?->unit ?? 'piece') }}" required maxlength="40">
                    </div>
                    <div class="field">
                        <label for="brand">Brand</label>
                        <input class="input" type="text" id="brand" name="brand" value="{{ old('brand', $product?->brand) }}" maxlength="150">
                    </div>
                    <div class="field">
                        <label for="model">Model</label>
                        <input class="input" type="text" id="model" name="model" value="{{ old('model', $product?->model) }}" maxlength="150">
                    </div>
                    <div class="field">
                        <label for="unit_price">Unit price</label>
                        <input class="input" type="number" id="unit_price" name="unit_price" value="{{ old('unit_price', $product?->unit_price ?? '0.00') }}" min="0" step="0.01" required>
                    </div>
                    <div class="field">
                        <label for="stock_quantity">Stock quantity</label>
                        <input class="input" type="number" id="stock_quantity" name="stock_quantity" value="{{ old('stock_quantity', $product?->stock_quantity ?? 0) }}" min="0" step="1" required>
                    </div>
                    <div class="field" style="grid-column:1/-1;">
                        <label for="description">Description</label>
                        <textarea class="textarea" id="description" name="description" rows="2" maxlength="2000">{{ old('description', $product?->description) }}</textarea>
                    </div>
                    <div class="field" style="grid-column:1/-1;">
                        <label for="specifications">Specifications</label>
                        <textarea class="textarea" id="specifications" name="specifications" rows="3" maxlength="2000">{{ old('specifications', $product?->specifications) }}</textarea>
                    </div>
                    <label class="checkbox-line" style="grid-column:1/-1;">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product?->is_active ?? true))>
                        Available in the supplier portal
                    </label>
                </div>
                <div class="card-foot">
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">{{ $product ? 'Save product' : 'Add product' }}</button>
                        <a class="btn btn-ghost" href="{{ route('suppliers.show', $supplier) }}">Cancel</a>
                    </div>
                </div>
            </section>

            <aside class="stack side-panel">
                <section class="card">
                    <div class="card-head"><h2>Supplier</h2></div>
                    <div class="card-body">
                        <p class="small"><strong>{{ $supplier->name }}</strong></p>
                        <p class="small muted">{{ $supplier->fullAddress() }}</p>
                        <p class="small muted mt-1">{{ $supplier->contact_person }} · {{ $supplier->phone }}</p>
                    </div>
                </section>
            </aside>
        </div>
    </form>
@endsection
