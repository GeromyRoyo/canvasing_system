@extends('layouts.app')

@section('title', $item->exists ? 'Edit item' : 'Add item')

@section('actions')
    <a class="btn btn-outline" href="{{ route('admin.items.index') }}">&larr; Back to items</a>
@endsection

@section('content')
    <div class="split">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>{{ $item->exists ? 'Item details' : 'New item' }}</h2>
                    <p>The unit is shown beside prices, e.g. “per kg” or “per box”.</p>
                </div>
            </div>

            <form
                method="POST"
                action="{{ $item->exists ? route('admin.items.update', $item) : route('admin.items.store') }}"
                class="card-body stack"
            >
                @csrf
                @if ($item->exists)
                    @method('PUT')
                @endif

                <div class="grid grid-2">
                    <div class="field">
                        <label for="name">Item name</label>
                        <input class="input" id="name" name="name" value="{{ old('name', $item->name) }}" required>
                    </div>

                    <div class="field">
                        <label for="sku">SKU / item code (optional)</label>
                        <input class="input" id="sku" name="sku" value="{{ old('sku', $item->sku) }}">
                    </div>
                </div>

                <div class="grid grid-2">
                    <div class="field">
                        <label for="unit">Unit of measure</label>
                        <input class="input" id="unit" name="unit" value="{{ old('unit', $item->unit) }}" placeholder="pc, kg, box, liter" required>
                    </div>

                    <div class="field">
                        <label for="category">Category (optional)</label>
                        <input class="input" id="category" name="category" value="{{ old('category', $item->category) }}" placeholder="Office supplies">
                    </div>
                </div>

                <div class="field">
                    <label for="description">Description (optional)</label>
                    <textarea class="textarea" id="description" name="description" rows="3">{{ old('description', $item->description) }}</textarea>
                </div>

                <label class="checkbox-line">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))>
                    Members can search for this item
                </label>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">
                        {{ $item->exists ? 'Save changes' : 'Add item' }}
                    </button>
                    <a class="btn btn-ghost" href="{{ route('admin.items.index') }}">Cancel</a>
                </div>
            </form>
        </div>

        <aside class="stack">
            <div class="card">
                <div class="card-head">
                    <h2>Prices are per store</h2>
                </div>
                <div class="card-body small muted stack-sm">
                    <p>An item only appears in a member's nearby results when at least one active store has an available price for it.</p>
                    <p>Use the price catalog to record each store's price for this item.</p>
                    <a class="btn btn-outline btn-block" href="{{ route('admin.prices.index') }}">Open price catalog</a>
                </div>
            </div>

            @if ($item->exists)
                <div class="card">
                    <div class="card-head">
                        <h2>Usage</h2>
                    </div>
                    <div class="card-body stack-sm small">
                        <div class="row-between">
                            <span class="muted">Store prices</span>
                            <strong>{{ $item->prices()->count() }}</strong>
                        </div>
                        <div class="row-between">
                            <span class="muted">Canvasses</span>
                            <strong>{{ $item->canvasses()->count() }}</strong>
                        </div>
                    </div>
                </div>
            @endif
        </aside>
    </div>
@endsection
