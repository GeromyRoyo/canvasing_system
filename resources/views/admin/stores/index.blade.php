@extends('layouts.app')

@section('title', 'Stores')

@section('actions')
    <a class="btn btn-primary" href="{{ route('admin.stores.create') }}">+ Add store</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>Store directory</h2>
            <p>Stores appear in member searches when they have a price for the item and are within the search radius.</p>
        </div>
    </div>

    <div class="card">
        <form class="filter-bar" method="GET" action="{{ route('admin.stores.index') }}">
            <div class="field is-grow">
                <label for="q">Search</label>
                <input class="input" id="q" name="q" type="search" value="{{ $term }}" placeholder="Store, address or city…">
            </div>
            <button class="btn btn-dark" type="submit">Search</button>
            @if ($term !== '')
                <a class="btn btn-ghost" href="{{ route('admin.stores.index') }}">Clear</a>
            @endif
        </form>

        @if ($stores->isEmpty())
            <div class="empty">
                <h3>No stores yet</h3>
                <p>Add the stores your team buys from, including their GPS coordinates.</p>
                <a class="btn btn-primary" href="{{ route('admin.stores.create') }}">Add the first store</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Store</th>
                            <th>Coordinates</th>
                            <th>Priced items</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stores as $store)
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <strong>{{ $store->name }}</strong>
                                        <span>{{ $store->fullAddress() }}</span>
                                        @if ($store->contact_number)
                                            <span>{{ $store->contact_number }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="mono small nowrap">
                                    {{ number_format($store->latitude, 5) }},<br>
                                    {{ number_format($store->longitude, 5) }}
                                </td>
                                <td>{{ $store->prices_count }}</td>
                                <td>
                                    <span class="badge badge-{{ $store->is_active ? 'active' : 'inactive' }}">
                                        {{ $store->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a class="btn btn-sm btn-outline" href="{{ route('admin.prices.index', ['store' => $store->id]) }}">Prices</a>
                                        <a class="btn btn-sm btn-outline" href="{{ route('admin.stores.edit', $store) }}">Edit</a>

                                        <form method="POST" action="{{ route('admin.stores.toggle', $store) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-sm btn-ghost {{ $store->is_active ? 'text-danger' : 'text-success' }}" type="submit">
                                                {{ $store->is_active ? 'Hide' : 'Show' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $stores->links() }}
        @endif
    </div>
@endsection
