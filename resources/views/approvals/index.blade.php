@extends('layouts.app')

@section('title', 'Approvals')

@section('actions')
    <a class="btn btn-outline" href="{{ route('canvasses.index') }}">All canvasses</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>Review member submissions</h2>
            <p>Open a saved canvass file, verify the prices, then approve or reject it with remarks.</p>
        </div>
        <span class="badge badge-submitted">{{ $counts['pending'] }} waiting</span>
    </div>

    <div class="card">
        <div style="padding: 12px 18px; border-bottom: 1px solid var(--line); background: var(--surface-2);">
            <div class="tabs">
                <a class="tab {{ $status === 'submitted' ? 'is-active' : '' }}" href="{{ route('approvals.index', ['status' => 'submitted']) }}">
                    Pending <span class="tab-count">{{ $counts['pending'] }}</span>
                </a>
                <a class="tab {{ $status === 'approved' ? 'is-active' : '' }}" href="{{ route('approvals.index', ['status' => 'approved']) }}">
                    Approved <span class="tab-count">{{ $counts['approved'] }}</span>
                </a>
                <a class="tab {{ $status === 'rejected' ? 'is-active' : '' }}" href="{{ route('approvals.index', ['status' => 'rejected']) }}">
                    Rejected <span class="tab-count">{{ $counts['rejected'] }}</span>
                </a>
                <a class="tab {{ $status === 'all' ? 'is-active' : '' }}" href="{{ route('approvals.index', ['status' => 'all']) }}">
                    All
                </a>
            </div>
        </div>

        <form class="filter-bar" method="GET" action="{{ route('approvals.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">

            <div class="field is-grow">
                <label for="q">Search</label>
                <input
                    class="input"
                    id="q"
                    name="q"
                    type="search"
                    value="{{ $term }}"
                    placeholder="Reference, member or item…"
                >
            </div>

            <button class="btn btn-dark" type="submit">Search</button>

            @if ($term !== '')
                <a class="btn btn-ghost" href="{{ route('approvals.index', ['status' => $status]) }}">Clear</a>
            @endif
        </form>

        @if ($canvasses->isEmpty())
            <div class="empty">
                <h3>Nothing here</h3>
                <p>
                    @if ($status === 'submitted')
                        No canvasses are waiting for approval right now.
                    @else
                        No {{ $status === 'all' ? '' : $status }} canvasses match this view.
                    @endif
                </p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Member</th>
                            <th>Item</th>
                            <th>Stores</th>
                            <th>Lowest</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($canvasses as $canvass)
                            <tr>
                                <td class="mono nowrap">{{ $canvass->reference_no }}</td>
                                <td>
                                    <div class="cell-main">
                                        <strong>{{ $canvass->user->name }}</strong>
                                        <span>{{ $canvass->user->email }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="cell-main">
                                        <strong>{{ $canvass->item->name }}</strong>
                                        <span>
                                            {{ rtrim(rtrim(number_format($canvass->quantity, 2), '0'), '.') }}
                                            {{ $canvass->item->unit }}
                                        </span>
                                    </div>
                                </td>
                                <td>{{ $canvass->selections->count() }}</td>
                                <td class="price-cell is-best">{{ \App\Support\Money::format($canvass->lowestPrice()) }}</td>
                                <td class="small muted nowrap">{{ $canvass->submitted_at?->format('M d, Y g:i A') }}</td>
                                <td>@include('partials.status-badge', ['status' => $canvass->status])</td>
                                <td class="right">
                                    <a class="btn btn-sm {{ $canvass->isPending() ? 'btn-primary' : 'btn-outline' }}" href="{{ route('approvals.show', $canvass) }}">
                                        {{ $canvass->isPending() ? 'Review' : 'Open' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $canvasses->links() }}
        @endif
    </div>
@endsection
