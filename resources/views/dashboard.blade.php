@extends('layouts.app')

@section('title', 'Dashboard')

@php($user = auth()->user())

@section('actions')
    @if ($user->isHead())
        <a class="btn btn-outline" href="{{ route('admin.users.create') }}">Create account</a>
        <a class="btn btn-primary" href="{{ route('approvals.index') }}">Review approvals</a>
    @else
        <a class="btn btn-primary" href="{{ route('canvass.create') }}">New canvass</a>
    @endif
@endsection

@section('content')
    @if ($user->isHead())
        <section class="hero">
            <h2>Good day, {{ strtok($user->name, ' ') }}.</h2>
            <p>
                @if ($stats['pending'] > 0)
                    {{ $stats['pending'] }} {{ \Illuminate\Support\Str::plural('canvass', $stats['pending']) }} waiting for your decision.
                    Review the saved PDF, then approve or reject with remarks.
                @else
                    Everything is reviewed. New member submissions will appear here for approval.
                @endif
            </p>
            <div class="row">
                <a class="btn btn-primary" href="{{ route('approvals.index') }}">Open approvals</a>
                <a class="btn" href="{{ route('canvasses.index') }}">Browse all canvasses</a>
            </div>
        </section>

        <div class="stat-grid">
            <div class="stat {{ $stats['pending'] > 0 ? 'is-alert' : '' }}">
                <div class="stat-label">For approval</div>
                <div class="stat-value">{{ $stats['pending'] }}</div>
                <div class="stat-foot">Saved files waiting for a decision</div>
            </div>
            <div class="stat">
                <div class="stat-label">Approved</div>
                <div class="stat-value">{{ $stats['approved'] }}</div>
                <div class="stat-foot">All-time approved canvasses</div>
            </div>
            <div class="stat {{ ($stats['requests'] ?? 0) > 0 ? '' : '' }}">
                <div class="stat-label">Open requests</div>
                <div class="stat-value">{{ $stats['requests'] ?? 0 }}</div>
                <div class="stat-foot">Items members are pricing out</div>
            </div>
            <div class="stat">
                <div class="stat-label">Members</div>
                <div class="stat-value">{{ $stats['members'] }}</div>
                <div class="stat-foot">Accounts you can manage</div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Requests to canvass</h2>
                    <p>Items you have asked members to price out.</p>
                </div>
                <div class="row">
                    <a class="btn btn-sm btn-ghost" href="{{ route('requests.index') }}">View all</a>
                    <a class="btn btn-sm btn-primary" href="{{ route('requests.create') }}">New request</a>
                </div>
            </div>

            @if (($requestItems ?? collect())->isEmpty())
                <div class="empty">
                    <h3>No requests yet</h3>
                    <p>Create a request to send an item to your members for pricing.</p>
                    <a class="btn btn-primary" href="{{ route('requests.create') }}">Create a request</a>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Minimum price</th>
                                <th>Qty</th>
                                <th>Canvasses</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($requestItems as $canvassRequest)
                                <tr>
                                    <td>
                                        <div class="cell-main">
                                            <a href="{{ route('requests.show', $canvassRequest) }}">
                                                <strong>{{ $canvassRequest->item->name }}</strong>
                                            </a>
                                            @if ($canvassRequest->notes)
                                                <span>{{ \Illuminate\Support\Str::limit($canvassRequest->notes, 50) }}</span>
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
                                        @if (($canvassRequest->approved_canvasses_count ?? 0) > 0)
                                            <span class="badge badge-approved">{{ $canvassRequest->approved_canvasses_count }} approved</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $canvassRequest->isOpen() ? 'badge-approved' : 'badge-inactive' }}">
                                            {{ $canvassRequest->status->label() }}
                                        </span>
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
            @endif
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Latest submissions</h2>
                    <p>Pending items are listed first.</p>
                </div>
                <a class="btn btn-sm btn-ghost" href="{{ route('canvasses.index') }}">View all</a>
            </div>

            @if ($recent->isEmpty())
                <div class="empty">
                    <h3>No canvasses yet</h3>
                    <p>Once a member saves a canvass, it will show up here for review.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Member</th>
                                <th>Item</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recent as $canvass)
                                <tr>
                                    <td class="mono nowrap">{{ $canvass->reference_no }}</td>
                                    <td>{{ $canvass->user->name }}</td>
                                    <td>
                                        <div class="cell-main">
                                            <strong>{{ $canvass->item->name }}</strong>
                                            <span>{{ $canvass->selections->count() }} stores compared</span>
                                        </div>
                                    </td>
                                    <td>@include('partials.status-badge', ['status' => $canvass->status])</td>
                                    <td class="small muted nowrap">{{ $canvass->submitted_at?->diffForHumans() }}</td>
                                    <td class="right">
                                        <a class="btn btn-sm btn-outline" href="{{ route('approvals.show', $canvass) }}">Review</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @include('partials.suggested-items')
    @else
        <section class="hero">
            <h2>What do you need to canvass today?</h2>
            <p>
                Search an item and we will list the stores near you that sell it, with their
                current prices. Pick at least {{ config('canvass.min_stores') }} stores, then save the sheet for approval.
            </p>
            <div class="row">
                <a class="btn btn-primary" href="{{ route('canvass.create') }}">Start a canvass</a>
                <a class="btn" href="{{ route('canvasses.index') }}">View my canvasses</a>
            </div>
        </section>

        <div class="stat-grid">
            <div class="stat">
                <div class="stat-label">My canvasses</div>
                <div class="stat-value">{{ $stats['total'] }}</div>
                <div class="stat-foot">Everything you have submitted</div>
            </div>
            <div class="stat {{ $stats['pending'] > 0 ? 'is-alert' : '' }}">
                <div class="stat-label">For approval</div>
                <div class="stat-value">{{ $stats['pending'] }}</div>
                <div class="stat-foot">Waiting on the head</div>
            </div>
            <div class="stat">
                <div class="stat-label">Approved</div>
                <div class="stat-value">{{ $stats['approved'] }}</div>
                <div class="stat-foot">Cleared by the head</div>
            </div>
            <div class="stat">
                <div class="stat-label">Rejected</div>
                <div class="stat-value">{{ $stats['rejected'] }}</div>
                <div class="stat-foot">Needs another look</div>
            </div>
        </div>

        @if (($openRequests ?? collect())->isNotEmpty())
            <div class="card">
                <div class="card-head">
                    <div>
                        <h2>Requests from the head</h2>
                        <p>Items the head wants priced out. You can still canvass any item below.</p>
                    </div>
                    <a class="btn btn-sm btn-ghost" href="{{ route('requests.index') }}">View all</a>
                </div>

                <div class="card-body">
                    <div class="request-grid">
                        @foreach ($openRequests as $canvassRequest)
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
                                        &middot; {{ \Illuminate\Support\Str::limit($canvassRequest->notes, 70) }}
                                    @endif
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
                </div>
            </div>
        @endif

        @include('partials.suggested-items')

            <div class="card">
                <div class="card-head">
                    <div>
                        <h2>Recent canvasses</h2>
                        <p>Your five latest submissions.</p>
                    </div>
                    <a class="btn btn-sm btn-ghost" href="{{ route('canvasses.index') }}">View all</a>
                </div>

                @if ($recent->isEmpty())
                    <div class="empty">
                        <h3>No canvasses yet</h3>
                        <p>Start by searching for an item you need to buy.</p>
                        <a class="btn btn-primary" href="{{ route('canvass.create') }}">Start a canvass</a>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Item</th>
                                    <th>Stores</th>
                                    <th>Lowest price</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recent as $canvass)
                                    <tr>
                                        <td class="mono nowrap">{{ $canvass->reference_no }}</td>
                                        <td>
                                            <div class="cell-main">
                                                <strong>{{ $canvass->item->name }}</strong>
                                                <span>{{ rtrim(rtrim(number_format($canvass->quantity, 2), '0'), '.') }} {{ $canvass->item->unit }}</span>
                                            </div>
                                        </td>
                                        <td>{{ $canvass->selections->count() }}</td>
                                        <td class="price-cell is-best">{{ \App\Support\Money::format($canvass->lowestPrice()) }}</td>
                                        <td>@include('partials.status-badge', ['status' => $canvass->status])</td>
                                        <td class="right">
                                            <a class="btn btn-sm btn-outline" href="{{ route('canvasses.show', $canvass) }}">Open</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- <div class="stack">
                <div class="card">
                    <div class="card-head">
                        <h2>How it works</h2>
                    </div>
                    <div class="card-body">
                        <ol class="stack-sm small muted" style="padding-left: 18px; margin: 0;">
                            <li>Search for the item you need to canvass.</li>
                            <li>Allow location access so we can sort nearby stores by distance.</li>
                            <li>Pick at least {{ config('canvass.min_stores') }} stores and save the sheet.</li>
                            <li>Print or download the PDF — the head will review the saved file.</li>
                        </ol>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <h2>Reminder</h2>
                    </div>
                    <div class="card-body small muted">
                        Prices shown come from the head's price catalog. If a store is missing or the
                        price looks outdated, tell the head before submitting.
                    </div>
                </div>
            </div> -->
    @endif
@endsection
