@extends('layouts.app')

@section('title', 'Suppliers')

@section('actions')
    @can('create', App\Models\Supplier::class)
        <a class="btn btn-primary" href="{{ route('suppliers.create') }}">Register supplier</a>
    @endcan
@endsection

@section('content')
    <div class="section-title">
        <div>
            <h2>Supplier registry</h2>
            <p class="muted small">Accredited suppliers can be invited to submit quotations.</p>
        </div>
    </div>

    <div class="card" style="margin-bottom: 16px;">
        <form class="filter-bar" method="GET" action="{{ route('suppliers.index') }}">
            <div class="field is-grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $term }}"
                    placeholder="Business name, registration no., email or city">
            </div>
            <div class="field">
                <label for="status">Accreditation</label>
                <select class="select" id="status" name="status">
                    <option value="">All</option>
                    @foreach (App\Enums\AccreditationStatus::options() as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="category">Category</label>
                <select class="select" id="category" name="category">
                    <option value="">All</option>
                    @foreach ($categories as $option)
                        <option value="{{ $option->id }}" @selected($category === $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-dark" type="submit">Filter</button>
        </form>
    </div>

    <div class="card">
        @if ($suppliers->isEmpty())
            <div class="empty">
                <h3>No suppliers found</h3>
                <p>Register a supplier or adjust your filters.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Business name</th>
                            <th>Contact</th>
                            <th>Categories</th>
                            <th>Accreditation</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suppliers as $supplier)
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <strong>{{ $supplier->business_name }}</strong>
                                        <span class="muted small">{{ $supplier->city ?: 'No city recorded' }}</span>
                                    </div>
                                </td>
                                <td class="small muted">
                                    {{ $supplier->contact_person ?: '—' }}
                                    <br>{{ $supplier->email ?: $supplier->phone }}
                                </td>
                                <td class="small">
                                    {{ $supplier->categories->pluck('name')->implode(', ') ?: '—' }}
                                </td>
                                <td>
                                    <span class="badge {{ $supplier->accreditation_status->badgeClass() }}">
                                        {{ $supplier->accreditation_status->label() }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ $supplier->status->badgeClass() }}">
                                        {{ $supplier->status->label() }}
                                    </span>
                                </td>
                                <td class="small">
                                    <a href="{{ route('suppliers.show', $supplier) }}">View</a>
                                    @can('update', $supplier)
                                        <span class="muted">&middot;</span>
                                        <a href="{{ route('suppliers.edit', $supplier) }}">Edit</a>
                                    @endcan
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
