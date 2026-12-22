@extends('layouts.app')

@section('title', 'Canvassing Requests')

@section('actions')
    <a class="btn btn-primary" href="{{ route('canvassing.create') }}">New request</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ auth()->user()->isEmployee() ? 'My canvassing requests' : 'All canvassing requests' }}</h2>
            <p>Track request forms, RFQs, supplier quotations, and final reports.</p>
        </div>
    </div>

    <div class="card">
        <form class="filter-bar" method="GET" action="{{ route('canvassing.index') }}">
            <div class="field is-grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Reference number, purpose, or requester">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach (\App\Enums\CanvassingStatus::options() as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-outline" href="{{ route('canvassing.index') }}">Reset</a>
        </form>

        @if ($requests->isEmpty())
            <div class="empty">
                <h3>No requests found</h3>
                <p>Create a canvassing request or adjust the filters above.</p>
                <a class="btn btn-primary" href="{{ route('canvassing.create') }}">Create request</a>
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
                            <th>Generated</th>
                            <th>Status</th>
                            <th class="right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($requests as $canvassRequest)
                            <tr>
                                <td class="mono nowrap">{{ $canvassRequest->reference_no }}</td>
                                <td>
                                    <div class="cell-main">
                                        <strong>{{ $canvassRequest->requester->name }}</strong>
                                        <span>{{ $canvassRequest->requester->position ?: 'Employee' }}</span>
                                    </div>
                                </td>
                                <td style="max-width:360px;">{{ \Illuminate\Support\Str::limit($canvassRequest->purpose, 100) }}</td>
                                <td class="nowrap">{{ $canvassRequest->items_count }}</td>
                                <td class="nowrap small">{{ $canvassRequest->submitted_at?->format('M j, Y') ?: '—' }}</td>
                                <td>@include('partials.status-badge', ['status' => $canvassRequest->status])</td>
                                <td>
                                    <div class="table-actions">
                                        <a class="btn btn-sm btn-outline" href="{{ route('canvassing.show', $canvassRequest) }}">Open</a>
                                        @if ($canvassRequest->canBeEditedBy(auth()->user()))
                                            <a class="btn btn-sm btn-ghost" href="{{ route('canvassing.edit', $canvassRequest) }}">Edit</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.pagination', ['paginator' => $requests])
        @endif
    </div>
@endsection
