@extends('layouts.app')

@section('title', 'Dashboard')

@section('actions')
    @if ($user->isEmployee() || $user->isAdmin())
        <a class="btn btn-primary" href="{{ route('canvassing.create') }}">New canvassing request</a>
    @endif
@endsection

@section('content')
    <section class="hero">
        <h2>{{ $user->isEmployee() ? 'Start a canvassing request.' : ($user->isHead() ? 'Monitor the canvassing workflow.' : 'Monitor the canvassing system.') }}</h2>
        <p>
            @if ($user->isEmployee())
                Build a request with as many items as you need, generate the request and canvassing forms, and track it through to the final supplier recommendation.
            @elseif ($user->isHead())
                View processed and completed requests, supplier quotations, and final canvassing reports.
            @else
                Manage accounts and suppliers, and monitor every canvassing transaction across the organization.
            @endif
        </p>
        <div class="row">
            @if ($user->isEmployee())
                <a class="btn btn-primary" href="{{ route('canvassing.create') }}">Create request</a>
                <a class="btn btn-outline" style="color:#e2f6f3;border-color:rgba(148,163,184,.4);" href="{{ route('canvassing.index') }}">My requests</a>
            @elseif ($user->isHead())
                <a class="btn btn-primary" href="{{ route('canvassing.index') }}">All requests</a>
                <a class="btn btn-outline" style="color:#e2f6f3;border-color:rgba(148,163,184,.4);" href="{{ route('suppliers.index') }}">Suppliers</a>
            @else
                <a class="btn btn-primary" href="{{ route('suppliers.index') }}">Manage suppliers</a>
                <a class="btn btn-outline" style="color:#e2f6f3;border-color:rgba(148,163,184,.4);" href="{{ route('admin.users.index') }}">User accounts</a>
            @endif
        </div>
    </section>

    @if ($canvassReady->isNotEmpty())
        <div class="alert alert-success">
            <div>
                <strong>Ready to canvass:</strong>
                {{ $canvassReady->count() }} request{{ $canvassReady->count() === 1 ? '' : 's' }}
                ({{ $canvassReady->pluck('reference_no')->implode(', ') }}) now {{ $canvassReady->count() === 1 ? 'has' : 'have' }}
                quotations from all suppliers. You can now canvass on the 3 suppliers and choose the lowest price per item.
                <a href="{{ route('canvass.index') }}">Open Canvass</a>
            </div>
        </div>
    @endif

    <section class="stat-grid">
        @foreach ($stats as $stat)
            <article class="stat">
                <p class="stat-label">{{ $stat['label'] }}</p>
                <p class="stat-value">{{ number_format($stat['value']) }}</p>
                <p class="stat-foot">{{ $stat['foot'] }}</p>
            </article>
        @endforeach
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>{{ ($user->isHead() || $user->isAdmin()) ? 'Latest canvassing activity' : 'My recent requests' }}</h2>
                <p>{{ $recent->count() }} record{{ $recent->count() === 1 ? '' : 's' }} shown</p>
            </div>
            <a class="btn btn-sm btn-outline" href="{{ route('canvassing.index') }}">View all</a>
        </div>

        @if ($recent->isEmpty())
            <div class="empty">
                <h3>No canvassing requests yet</h3>
                <p>Create a request to start the canvassing, supplier, and quotation workflow.</p>
                @if ($user->isEmployee() || $user->isAdmin())
                    <a class="btn btn-primary" href="{{ route('canvassing.create') }}">Create the first request</a>
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Requester</th>
                            <th>Purpose</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th class="right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $canvassRequest)
                            <tr>
                                <td class="mono nowrap">{{ $canvassRequest->reference_no }}</td>
                                <td>{{ $canvassRequest->requester->name }}</td>
                                <td style="max-width:340px;">{{ \Illuminate\Support\Str::limit($canvassRequest->purpose, 90) }}</td>
                                <td class="nowrap">{{ $canvassRequest->items->count() }} item{{ $canvassRequest->items->count() === 1 ? '' : 's' }}</td>
                                <td>@include('partials.status-badge', ['status' => $canvassRequest->status])</td>
                                <td class="right">
                                    <a class="btn btn-sm btn-outline" href="{{ route('canvassing.show', $canvassRequest) }}">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
