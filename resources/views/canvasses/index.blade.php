@extends('layouts.app')

@section('title', 'Canvasses')

@section('actions')
    @if (auth()->user()->isMember())
        <a class="btn btn-primary" href="{{ route('canvass.create') }}">+ New canvass</a>
    @else
        <a class="btn btn-primary" href="{{ route('approvals.index') }}">Review approvals</a>
    @endif
@endsection

@section('content')
    <div class="card">
        <form class="filter-bar" method="GET" action="{{ route('canvasses.index') }}">
            <div class="field is-grow">
                <label for="q">Search</label>
                <input
                    class="input"
                    id="q"
                    name="q"
                    type="search"
                    value="{{ $term }}"
                    placeholder="Reference, item or member…"
                >
            </div>

            <div class="field">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach (\App\Enums\CanvassStatus::options() as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <button class="btn btn-dark" type="submit">Filter</button>

            @if ($term !== '' || $status !== '')
                <a class="btn btn-ghost" href="{{ route('canvasses.index') }}">Clear</a>
            @endif
        </form>

        @if ($canvasses->isEmpty())
            <div class="empty">
                <h3>No canvasses found</h3>
                <p>
                    @if ($term !== '' || $status !== '')
                        Try a different search term or status filter.
                    @elseif (auth()->user()->isMember())
                        You have not submitted a canvass yet. Start by searching for an item.
                    @else
                        Members have not submitted any canvasses yet.
                    @endif
                </p>

                @if (auth()->user()->isMember())
                    <a class="btn btn-primary" href="{{ route('canvass.create') }}">Start a canvass</a>
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Item</th>
                            @if (auth()->user()->isHead())
                                <th>Member</th>
                            @endif
                            <th>Stores</th>
                            <th>Price range</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($canvasses as $canvass)
                            <tr>
                                <td class="mono nowrap">{{ $canvass->reference_no }}</td>
                                <td>
                                    <div class="cell-main">
                                        <strong>{{ $canvass->item->name }}</strong>
                                        <span>
                                            {{ rtrim(rtrim(number_format($canvass->quantity, 2), '0'), '.') }}
                                            {{ $canvass->item->unit }}
                                        </span>
                                    </div>
                                </td>
                                @if (auth()->user()->isHead())
                                    <td>{{ $canvass->user->name }}</td>
                                @endif
                                <td>{{ $canvass->selections->count() }}</td>
                                <td class="price-cell">
                                    {{ \App\Support\Money::format($canvass->lowestPrice()) }}
                                    &ndash;
                                    {{ \App\Support\Money::format($canvass->highestPrice()) }}
                                </td>
                                <td>@include('partials.status-badge', ['status' => $canvass->status])</td>
                                <td class="small muted nowrap">{{ $canvass->submitted_at?->format('M d, Y g:i A') }}</td>
                                <td class="right">
                                    <a class="btn btn-sm btn-outline" href="{{ route('canvasses.show', $canvass) }}">Open</a>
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
