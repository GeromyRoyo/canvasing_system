@extends('layouts.app')

@section('title', 'Canvass requests')

@section('actions')
    @if (auth()->user()->isHead())
        <a class="btn btn-primary" href="{{ route('requests.create') }}">+ New request</a>
    @else
        <a class="btn btn-primary" href="{{ route('canvass.create') }}">+ New canvass</a>
    @endif
@endsection

@section('content')
    @php($user = auth()->user())

    @if ($user->isHead())
        <section class="hero">
            <h2>Ask members to canvass an item.</h2>
            <p>
                Set the item you need and the minimum price you will accept. Members compare nearby
                store prices and submit the sheet; the minimum price is a target shown for reference.
            </p>
            <div class="row">
                <a class="btn btn-primary" href="{{ route('requests.create') }}">New request</a>
                <a class="btn" href="{{ route('canvasses.index') }}">All canvasses</a>
            </div>
        </section>

        @if ($counts['open'] === 0 && $counts['closed'] === 0)
            <div class="card">
                <div class="empty">
                    <h3>No requests yet</h3>
                    <p>Create the first request to send an item to your members for pricing.</p>
                    <a class="btn btn-primary" href="{{ route('requests.create') }}">Create a request</a>
                </div>
            </div>
        @else
            <div class="card">
                <div class="card-head">
                    <div>
                        <h2>Your requests</h2>
                        <p>
                            {{ $counts['open'] }} open &middot; {{ $counts['closed'] }} closed
                        </p>
                    </div>
                    <form class="row" method="GET" action="{{ route('requests.index') }}">
                        <select class="select" name="status" onchange="this.form.submit()">
                            <option value="">All</option>
                            @foreach (\App\Enums\CanvassRequestStatus::options() as $value => $label)
                                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Minimum price</th>
                                <th>Quantity</th>
                                <th>Canvasses</th>
                                <th>Status</th>
                                <th>Requested</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($requests as $canvassRequest)
                                <tr>
                                    <td>
                                        <div class="cell-main">
                                            <a href="{{ route('requests.show', $canvassRequest) }}">
                                                <strong>{{ $canvassRequest->item->name }}</strong>
                                            </a>
                                            @if ($canvassRequest->notes)
                                                <span>{{ \Illuminate\Support\Str::limit($canvassRequest->notes, 60) }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="price-cell">
                                        {{ \App\Support\Money::format($canvassRequest->min_price) }}
                                        <span class="muted">/ {{ $canvassRequest->item->unit }}</span>
                                    </td>
                                    <td>
                                        {{ rtrim(rtrim(number_format($canvassRequest->quantity, 2), '0'), '.') }}
                                        {{ $canvassRequest->item->unit }}
                                    </td>
                                    <td>
                                        {{ $canvassRequest->canvasses_count }}
                                        @if ($canvassRequest->approved_canvasses_count > 0)
                                            <span class="badge badge-approved">{{ $canvassRequest->approved_canvasses_count }} approved</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $canvassRequest->isOpen() ? 'badge-approved' : 'badge-inactive' }}">
                                            {{ $canvassRequest->status->label() }}
                                        </span>
                                    </td>
                                    <td class="small muted nowrap">
                                        {{ $canvassRequest->created_at->diffForHumans() }}
                                    </td>
                                    <td class="right">
                                        @if ($canvassRequest->isOpen())
                                            <form method="POST" action="{{ route('requests.close', $canvassRequest) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn-sm btn-ghost" type="submit">Close</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('requests.reopen', $canvassRequest) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn-sm btn-outline" type="submit">Reopen</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $requests->links() }}
            </div>
        @endif
    @else
        <section class="hero">
            <h2>Items the head wants priced out.</h2>
            <p>
                Pick a request below to compare nearby store prices for it. You can still canvass any
                item from the catalog on your own.
            </p>
            <div class="row">
                <a class="btn btn-primary" href="{{ route('canvass.create') }}">Search all items</a>
                <a class="btn" href="{{ route('canvasses.index') }}">My canvasses</a>
            </div>
        </section>

        @if ($requests->isEmpty())
            <div class="card">
                <div class="empty">
                    <h3>No open requests right now</h3>
                    <p>The head has not asked for anything yet. Search an item below to canvass it yourself.</p>
                    <a class="btn btn-primary" href="{{ route('canvass.create') }}">Start a canvass</a>
                </div>
            </div>
        @else
            <div class="request-grid">
                @foreach ($requests as $canvassRequest)
                    <article class="request-card">
                        <div class="row-between">
                            <h3>{{ $canvassRequest->item->name }}</h3>
                            <span class="chip">{{ $canvassRequest->item->unit }}</span>
                        </div>

                        <div class="request-price">
                            Minimum {{ \App\Support\Money::format($canvassRequest->min_price) }}
                            <span class="muted">/ {{ $canvassRequest->item->unit }}</span>
                        </div>

                        <p class="small muted">
                            Quantity needed:
                            {{ rtrim(rtrim(number_format($canvassRequest->quantity, 2), '0'), '.') }}
                            {{ $canvassRequest->item->unit }}
                            @if ($canvassRequest->notes)
                                &middot; {{ \Illuminate\Support\Str::limit($canvassRequest->notes, 80) }}
                            @endif
                        </p>

                        <p class="small muted">
                            Requested by {{ $canvassRequest->requester->name }}
                            &middot; {{ $canvassRequest->created_at->diffForHumans() }}
                        </p>

                        <a
                            class="btn btn-primary btn-block"
                            href="{{ route('canvass.item', ['item' => $canvassRequest->item_id, 'request' => $canvassRequest->id]) }}"
                        >
                            Canvass this item &rarr;
                        </a>
                    </article>
                @endforeach
            </div>

            {{ $requests->links() }}
        @endif
    @endif
@endsection
