@extends('layouts.app')

@section('title', 'Items')

@section('actions')
    <a class="btn btn-primary" href="{{ route('admin.items.create') }}">+ Add item</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>Item catalog</h2>
            <p>These are the items members can search for when canvassing.</p>
        </div>
    </div>

    <div class="card">
        <form class="filter-bar" method="GET" action="{{ route('admin.items.index') }}">
            <div class="field is-grow">
                <label for="q">Search</label>
                <input class="input" id="q" name="q" type="search" value="{{ $term }}" placeholder="Item, SKU or category…">
            </div>
            <button class="btn btn-dark" type="submit">Search</button>
            @if ($term !== '')
                <a class="btn btn-ghost" href="{{ route('admin.items.index') }}">Clear</a>
            @endif
        </form>

        @if ($items->isEmpty())
            <div class="empty">
                <h3>No items yet</h3>
                <p>Add the products or supplies your team needs to canvass.</p>
                <a class="btn btn-primary" href="{{ route('admin.items.create') }}">Add the first item</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Unit</th>
                            <th>Category</th>
                            <th>Store prices</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <strong>{{ $item->name }}</strong>
                                        @if ($item->sku)
                                            <span class="mono">{{ $item->sku }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ $item->unit }}</td>
                                <td class="small muted">{{ $item->category ?: '—' }}</td>
                                <td>{{ $item->prices_count }}</td>
                                <td>
                                    <span class="badge badge-{{ $item->is_active ? 'active' : 'inactive' }}">
                                        {{ $item->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a class="btn btn-sm btn-outline" href="{{ route('admin.items.edit', $item) }}">Edit</a>

                                        <form method="POST" action="{{ route('admin.items.toggle', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-sm btn-ghost {{ $item->is_active ? 'text-danger' : 'text-success' }}" type="submit">
                                                {{ $item->is_active ? 'Hide' : 'Show' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $items->links() }}
        @endif
    </div>
@endsection
