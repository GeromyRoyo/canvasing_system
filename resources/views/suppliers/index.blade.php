@extends('layouts.app')

@section('title', 'Suppliers')

@section('actions')
    <a class="btn btn-primary" href="{{ route('suppliers.create') }}">Register supplier</a>
@endsection

@section('content')
    @php($isEmployee = auth()->user()->isEmployee())

    <div class="page-head">
        <div>
            <h2>Supplier registry</h2>
            <p>Ten suppliers are registered in Urdaneta City, Pangasinan. Only active suppliers can receive RFQs.</p>
        </div>
    </div>

    <div class="card">
        <form class="filter-bar" method="GET" action="{{ route('suppliers.index') }}">
            <div class="field is-grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Store name, code, contact person, or category">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-outline" href="{{ route('suppliers.index') }}">Reset</a>
        </form>

        @if ($suppliers->isEmpty())
            <div class="empty">
                <h3>No suppliers found</h3>
                <p>Adjust the search filters or add a new supplier.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Supplier</th>
                            <th>Contact</th>
                            <th>Address</th>
                            <th>Categories</th>
                            @unless ($isEmployee)
                                <th>Products</th>
                            @endunless
                            <th>RFQs</th>
                            @unless ($isEmployee)
                                <th>Status</th>
                            @endunless
                            <th class="right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suppliers as $supplier)
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <strong>{{ $supplier->name }}</strong>
                                        <span>{{ $supplier->code }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="cell-main">
                                        <strong>{{ $supplier->contact_person }}</strong>
                                        <span>{{ $supplier->email }}</span>
                                        <span>{{ $supplier->phone }}</span>
                                    </div>
                                </td>
                                <td class="small">{{ $supplier->fullAddress() }}</td>
                                <td class="small" style="max-width:220px;">{{ $supplier->categories ?: '—' }}</td>
                                @unless ($isEmployee)
                                    <td class="nowrap">{{ $supplier->products_count }}</td>
                                @endunless
                                <td class="nowrap">{{ $supplier->rfqs_count }}</td>
                                @unless ($isEmployee)
                                    <td><span class="badge {{ $supplier->isActive() ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($supplier->status) }}</span></td>
                                @endunless
                                <td>
                                    <div class="table-actions">
                                        <a class="btn btn-sm btn-outline" href="{{ route('suppliers.show', $supplier) }}">Open</a>
                                        @if (auth()->user()->isAdmin())
                                            <a class="btn btn-sm btn-ghost" href="{{ route('suppliers.edit', $supplier) }}">Edit</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.pagination', ['paginator' => $suppliers])
        @endif
    </div>
@endsection
