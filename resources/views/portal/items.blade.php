@extends('layouts.app')

@section('title', 'Items & Supplies')

@section('actions')
    <a class="btn btn-primary" href="#add-supply-card">+ Add Supply / Resupply</a>
    <a class="btn btn-outline" href="{{ route('portal.dashboard') }}">Back to Assigned RFQs</a>
@endsection

@section('content')
    <section class="hero">
        <h2>{{ $supplier->name }} · Items by Category</h2>
        <p>
            Browse all store supplies grouped by category, restock existing items, or add new supply items to your catalog.
        </p>
        <div class="row">
            <span class="badge badge-featured">{{ $allProducts->count() }} total items</span>
            <span class="badge badge-active">{{ $categoryCounts->count() }} categories</span>
            <span class="badge badge-approved">{{ number_format($allProducts->sum('stock_quantity')) }} total units in stock</span>
        </div>
    </section>

    <section class="card" id="add-supply-card">
        <div class="card-head">
            <div>
                <h2>Add New Supply or Restock Item</h2>
                <p>Enter a new item to add it to your category catalog, or enter an existing item name to add to its stock quantity.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('portal.items.store') }}">
            @csrf
            <div class="card-body grid grid-3">
                <div class="field">
                    <label for="supply-name">Item / supply name</label>
                    <input class="input" type="text" id="supply-name" name="name" value="{{ old('name') }}" list="existing-supplier-items" required maxlength="255" placeholder="e.g. A4 Bond Paper or new supply">
                </div>
                <div class="field">
                    <label for="supply-category">Category</label>
                    <input class="input" type="text" id="supply-category" name="category" value="{{ old('category', $selectedCategory) }}" list="category-options" required maxlength="150" placeholder="Select or type category">
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="supply-stock">Quantity to add</label>
                        <input class="input" type="number" id="supply-stock" name="stock_quantity" value="{{ old('stock_quantity', 10) }}" min="1" step="1" required>
                    </div>
                    <div class="field">
                        <label for="supply-unit">Unit</label>
                        <input class="input" type="text" id="supply-unit" name="unit" value="{{ old('unit', 'piece') }}" list="unit-options" required maxlength="40">
                    </div>
                </div>
                <div class="field">
                    <label for="supply-brand">Brand</label>
                    <input class="input" type="text" id="supply-brand" name="brand" value="{{ old('brand') }}" maxlength="150" placeholder="Optional brand">
                </div>
                <div class="field">
                    <label for="supply-model">Model</label>
                    <input class="input" type="text" id="supply-model" name="model" value="{{ old('model') }}" maxlength="150" placeholder="Optional model">
                </div>
                <div class="field">
                    <label for="supply-price">Unit price ({{ config('canvass.currency_symbol', '₱') }})</label>
                    <input class="input" type="number" id="supply-price" name="unit_price" value="{{ old('unit_price', '0.00') }}" min="0" step="0.01" required>
                </div>
                <div class="field" style="grid-column: 1 / -1;">
                    <label for="supply-specs">Specifications</label>
                    <input class="input" type="text" id="supply-specs" name="specifications" value="{{ old('specifications') }}" maxlength="2000" placeholder="Size, capacity, material, pack count, or technical details">
                </div>
            </div>
            <div class="card-foot">
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">Save Supply Item</button>
                </div>
            </div>
        </form>
    </section>

    <section class="card">
        <form class="filter-bar" method="GET" action="{{ route('portal.items.index') }}">
            <div class="field is-grow">
                <label for="q">Search items</label>
                <input class="input" type="search" id="q" name="q" value="{{ $searchTerm }}" placeholder="Search by item name, category, brand, model, or specs">
            </div>
            <div class="field">
                <label for="category">Category</label>
                <select class="select" id="category" name="category">
                    <option value="">All categories ({{ $allProducts->count() }})</option>
                    @foreach ($categoryCounts as $catName => $count)
                        <option value="{{ $catName }}" @selected($selectedCategory === $catName)>{{ $catName }} ({{ $count }})</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
            @if ($selectedCategory !== '' || $searchTerm !== '')
                <a class="btn btn-outline" href="{{ route('portal.items.index') }}">Reset</a>
            @endif
        </form>

        <div class="card-body" style="padding-top: 0;">
            <div class="chip-row">
                <a class="chip {{ $selectedCategory === '' ? 'badge-featured' : '' }}" href="{{ route('portal.items.index', array_filter(['q' => $searchTerm])) }}">
                    All Categories ({{ $allProducts->count() }})
                </a>
                @foreach ($categoryCounts as $catName => $count)
                    <a class="chip {{ $selectedCategory === $catName ? 'badge-featured' : '' }}" href="{{ route('portal.items.index', array_filter(['category' => $catName, 'q' => $searchTerm])) }}">
                        {{ $catName }} ({{ $count }})
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    @if ($groupedByCategory->isEmpty())
        <section class="card">
            <div class="empty">
                <h3>No matching items found</h3>
                <p>Try clearing the category or search filter, or add a new supply item above.</p>
            </div>
        </section>
    @else
        @foreach ($groupedByCategory as $categoryName => $items)
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2>{{ $categoryName }}</h2>
                        <p>{{ $items->count() }} {{ \Illuminate\Support\Str::plural('item', $items->count()) }} in this category · {{ number_format($items->sum('stock_quantity')) }} total units in stock</p>
                    </div>
                    <span class="badge badge-featured">{{ $categoryName }}</span>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>Brand / Model</th>
                                <th>Specifications</th>
                                <th class="right">Unit Price</th>
                                <th class="right">Available Stock</th>
                                <th class="right" style="min-width: 240px;">Quick Resupply</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $product)
                                <tr>
                                    <td>
                                        <div class="cell-main">
                                            <strong>{{ $product->name }}</strong>
                                            <span>{{ $product->category ?: 'Uncategorized' }}</span>
                                        </div>
                                    </td>
                                    <td class="small">{{ trim(($product->brand ?: '—').' '.($product->model ?: '')) }}</td>
                                    <td class="small muted" style="max-width: 280px;">{{ $product->specifications ?: $product->description ?: '—' }}</td>
                                    <td class="right price-cell">{{ \App\Support\Money::format($product->unit_price) }}</td>
                                    <td class="right nowrap">
                                        <strong>{{ number_format($product->stock_quantity) }}</strong> {{ $product->unit }}
                                    </td>
                                    <td class="right">
                                        <form method="POST" action="{{ route('portal.items.resupply', $product) }}" class="table-actions" style="justify-content: flex-end;">
                                            @csrf
                                            <input
                                                class="input"
                                                type="number"
                                                name="add_quantity"
                                                min="1"
                                                step="1"
                                                value="10"
                                                required
                                                aria-label="Add quantity for {{ $product->name }}"
                                                style="width: 86px; height: 32px; padding: 4px 8px;"
                                            >
                                            <button class="btn btn-sm btn-primary" type="submit">+ Resupply</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    @endif

    <datalist id="existing-supplier-items">
        @foreach ($allProducts as $product)
            <option value="{{ $product->name }}">{{ $product->category }} · {{ $product->unit }}</option>
        @endforeach
    </datalist>

    <datalist id="category-options">
        @foreach ($allCategories as $categoryOption)
            <option value="{{ $categoryOption }}">
        @endforeach
    </datalist>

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
        <option value="gallon">
        <option value="pad">
        <option value="tube">
        <option value="kilogram">
        <option value="square foot">
    </datalist>
@endsection
