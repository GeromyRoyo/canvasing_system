@extends('layouts.app')

@section('title', $supplier->name)

@section('actions')
    <a class="btn btn-outline" href="{{ route('suppliers.index') }}">Back to suppliers</a>
    @if ($isAdmin)
        <a class="btn btn-primary" href="{{ route('suppliers.products.create', $supplier) }}">Add supply</a>
        <a class="btn btn-outline" href="{{ route('suppliers.edit', $supplier) }}">Edit supplier</a>
    @endif
@endsection

@section('content')
    <section class="detail-hero">
        <div>
            <div class="row" style="gap:10px;">
                <h2>{{ $supplier->name }}</h2>
                <span class="badge {{ $supplier->isActive() ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($supplier->status) }}</span>
            </div>
            <p class="reference mt-1">{{ $supplier->code }}</p>
            <p class="muted mt-1">{{ $supplier->fullAddress() }}</p>
        </div>
        @if ($isAdmin)
            <form method="POST" action="{{ route('suppliers.toggle', $supplier) }}">
                @csrf
                <button class="btn {{ $supplier->isActive() ? 'btn-danger' : 'btn-primary' }}" type="submit">
                    {{ $supplier->isActive() ? 'Mark inactive' : 'Mark active' }}
                </button>
            </form>
        @endif
    </section>

    <div class="split">
        <div class="stack">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2>Supplier inventory by category</h2>
                        <p>{{ $supplier->products->count() }} product{{ $supplier->products->count() === 1 ? '' : 's' }} across {{ $categoryCounts->count() }} {{ \Illuminate\Support\Str::plural('category', $categoryCounts->count()) }}.</p>
                    </div>
                    @if ($isAdmin)
                        <a class="btn btn-sm btn-primary" href="{{ route('suppliers.products.create', $supplier) }}">Add product</a>
                    @endif
                </div>

                <form class="filter-bar" method="GET" action="{{ route('suppliers.show', $supplier) }}">
                    <div class="field is-grow">
                        <label for="q">Search inventory</label>
                        <input class="input" type="search" id="q" name="q" value="{{ $searchTerm }}" placeholder="Search item, category, brand, model, or specs">
                    </div>
                    <div class="field">
                        <label for="category">Category</label>
                        <select class="select" id="category" name="category">
                            <option value="">All categories ({{ $supplier->products->count() }})</option>
                            @foreach ($categoryCounts as $catName => $count)
                                <option value="{{ $catName }}" @selected($selectedCategory === $catName)>{{ $catName }} ({{ $count }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-primary" type="submit">Filter</button>
                    @if ($selectedCategory !== '' || $searchTerm !== '')
                        <a class="btn btn-outline" href="{{ route('suppliers.show', $supplier) }}">Reset</a>
                    @endif
                </form>

                <div class="card-body" style="padding-top: 0;">
                    <div class="chip-row">
                        <a class="chip {{ $selectedCategory === '' ? 'badge-featured' : '' }}" href="{{ route('suppliers.show', ['supplier' => $supplier, 'q' => $searchTerm ?: null]) }}">
                            All ({{ $supplier->products->count() }})
                        </a>
                        @foreach ($categoryCounts as $catName => $count)
                            <a class="chip {{ $selectedCategory === $catName ? 'badge-featured' : '' }}" href="{{ route('suppliers.show', array_filter(['supplier' => $supplier, 'category' => $catName, 'q' => $searchTerm])) }}">
                                {{ $catName }} ({{ $count }})
                            </a>
                        @endforeach
                    </div>
                </div>

                @if ($groupedProducts->isEmpty())
                    <div class="empty">
                        <h3>No matching inventory items</h3>
                        <p>Clear the active filter to see all inventory items for this supplier.</p>
                    </div>
                @else
                    @foreach ($groupedProducts as $categoryName => $categoryItems)
                        <div style="padding: 12px 18px; background: var(--surface-2); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center;">
                            <strong>{{ $categoryName }}</strong>
                            <span class="badge badge-featured">{{ $categoryItems->count() }} {{ \Illuminate\Support\Str::plural('item', $categoryItems->count()) }}</span>
                        </div>
                        <div class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Brand / Model</th>
                                        <th class="right">Unit price</th>
                                        <th class="right">Stock</th>
                                        @if ($isAdmin)
                                            <th class="right">Actions</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($categoryItems as $product)
                                        <tr>
                                            <td>
                                                <div class="cell-main">
                                                    <strong>{{ $product->name }}</strong>
                                                    <span>{{ \Illuminate\Support\Str::limit($product->specifications ?: $product->description, 90) }}</span>
                                                </div>
                                            </td>
                                            <td class="small">{{ trim(($product->brand ?: '—').' '.($product->model ?: '')) }}</td>
                                            <td class="right price-cell">{{ \App\Support\Money::format($product->unit_price) }}</td>
                                            <td class="right nowrap"><strong>{{ number_format($product->stock_quantity) }}</strong> {{ $product->unit }}</td>
                                            @if ($isAdmin)
                                                <td>
                                                    <div class="table-actions">
                                                        <a class="btn btn-sm btn-ghost" href="{{ route('suppliers.products.edit', [$supplier, $product]) }}">Edit</a>
                                                        <form method="POST" action="{{ route('suppliers.products.destroy', [$supplier, $product]) }}" onsubmit="return confirm('Remove this product from the supplier inventory?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                                        </form>
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                @endif

            </section>

            <section class="card">
                <div class="card-head"><h2>RFQ history</h2></div>
                @if ($supplier->rfqs->isEmpty())
                    <div class="empty">
                        <h3>No RFQs yet</h3>
                        <p>Processed canvassing requests sent to this supplier will appear here.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Canvassing reference</th>
                                    <th>RFQ number</th>
                                    <th>Sent</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th class="right">Quotation</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($supplier->rfqs as $rfq)
                                    <tr>
                                        <td class="mono">{{ $rfq->request->reference_no }}</td>
                                        <td class="mono">{{ $rfq->rfq_no }}</td>
                                        <td class="small">{{ $rfq->sent_at?->format('M j, Y') ?: '—' }}</td>
                                        <td class="small">{{ $rfq->deadline->format('M j, Y') }}</td>
                                        <td><span class="badge {{ $rfq->status->badgeClass() }}">{{ $rfq->status->label() }}</span></td>
                                        <td class="right price-cell">
                                            @if ($rfq->quotation)
                                                {{ \App\Support\Money::format($rfq->quotation->total_amount) }}
                                            @else
                                                <span class="muted small">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <aside class="stack side-panel">
            <section class="card">
                <div class="card-head"><h2>Contact information</h2></div>
                <div class="card-body">
                    <dl class="kv">
                        <div>
                            <dt>Supplier ID</dt>
                            <dd class="mono">{{ $supplier->code }}</dd>
                        </div>
                        <div>
                            <dt>Contact person</dt>
                            <dd>{{ $supplier->contact_person }}</dd>
                        </div>
                        <div>
                            <dt>Email</dt>
                            <dd class="soft">{{ $supplier->email }}</dd>
                        </div>
                        <div>
                            <dt>Contact number</dt>
                            <dd class="soft">{{ $supplier->phone }}</dd>
                        </div>
                        <div>
                            <dt>City</dt>
                            <dd class="soft">{{ $supplier->city }}</dd>
                        </div>
                        <div>
                            <dt>Province</dt>
                            <dd class="soft">{{ $supplier->province }}</dd>
                        </div>
                    </dl>
                    <div class="divider"></div>
                    <p class="label">Product categories</p>
                    <div class="chip-row mt-1">
                        @foreach ($supplier->categoryList() as $category)
                            <span class="chip">{{ $category }}</span>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2>Portal account</h2></div>
                <div class="card-body">
                    @if ($supplier->user)
                        <p class="small"><strong>{{ $supplier->user->name }}</strong><br>{{ $supplier->user->email }}</p>
                        <p class="hint mt-1">This account can access only the RFQs assigned to this supplier.</p>
                    @else
                        <p class="small muted">No supplier portal account is linked yet. An administrator can create one under User Accounts.</p>
                    @endif
                </div>
            </section>
        </aside>
    </div>
@endsection
