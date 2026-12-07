@extends('layouts.app')

@section('title', 'Price catalog')

@section('actions')
    <a class="btn btn-outline" href="{{ route('admin.stores.index') }}">Manage stores</a>
    <a class="btn btn-outline" href="{{ route('admin.items.index') }}">Manage items</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>Store price catalog</h2>
            <p>Prices here are what members see in nearby search results.</p>
        </div>
    </div>

    @if ($stores->isEmpty())
        <div class="card">
            <div class="empty">
                <h3>No active stores</h3>
                <p>Add a store first, then come back to record its item prices.</p>
                <a class="btn btn-primary" href="{{ route('admin.stores.create') }}">Add store</a>
            </div>
        </div>
    @else
        <div class="card">
            <form class="filter-bar" method="GET" action="{{ route('admin.prices.index') }}">
                <div class="field is-grow">
                    <label for="store">Store</label>
                    <select class="select" id="store" name="store" onchange="this.form.submit()">
                        @foreach ($stores as $store)
                            <option value="{{ $store->id }}" @selected($selectedStore?->id === $store->id)>
                                {{ $store->name }} — {{ $store->fullAddress() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <noscript>
                    <button class="btn btn-dark" type="submit">Load</button>
                </noscript>
            </form>

            @if ($items->isEmpty())
                <div class="empty">
                    <h3>No active items</h3>
                    <p>Add items to the catalog before recording prices.</p>
                    <a class="btn btn-primary" href="{{ route('admin.items.create') }}">Add item</a>
                </div>
            @else
                <form method="POST" action="{{ route('admin.prices.update', $selectedStore) }}">
                    @csrf
                    @method('PUT')

                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Unit</th>
                                    <th style="width: 180px;">Price ({{ config('canvass.currency_symbol') }})</th>
                                    <th style="width: 120px;">Available</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $item)
                                    @php($price = $prices->get($item->id))
                                    <tr>
                                        <td>
                                            <div class="cell-main">
                                                <strong>{{ $item->name }}</strong>
                                                @if ($item->sku)
                                                    <span class="mono">{{ $item->sku }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="small muted">{{ $item->unit }}</td>
                                        <td>
                                            <input
                                                class="input"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                name="prices[{{ $item->id }}][price]"
                                                value="{{ old("prices.{$item->id}.price", $price?->price) }}"
                                                placeholder="0.00"
                                                aria-label="Price for {{ $item->name }}"
                                            >
                                        </td>
                                        <td>
                                            <label class="checkbox-line">
                                                <input type="hidden" name="prices[{{ $item->id }}][available]" value="0">
                                                <input
                                                    type="checkbox"
                                                    name="prices[{{ $item->id }}][available]"
                                                    value="1"
                                                    @checked(old("prices.{$item->id}.available", $price?->is_available ?? true))
                                                >
                                                Available
                                            </label>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="card-foot row-between">
                        <span class="small muted">
                            {{ $prices->count() }} of {{ $items->count() }} items priced.
                            Leave a price blank to remove it from this store.
                        </span>
                        <div class="row">
                            <button class="btn btn-primary" type="submit">Save prices</button>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    @endif
@endsection
