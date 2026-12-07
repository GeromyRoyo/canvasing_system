@extends('layouts.app')

@section('title', 'Request ' . $canvassRequest->item->name)

@section('actions')
    <a class="btn btn-outline" href="{{ route('requests.index') }}">&larr; Back to requests</a>
    @if (auth()->user()->isHead())
        @if ($canvassRequest->isOpen())
            <form method="POST" action="{{ route('requests.close', $canvassRequest) }}" style="display:inline;">
                @csrf
                @method('PATCH')
                <button class="btn btn-outline" type="submit">Close request</button>
            </form>
        @else
            <form method="POST" action="{{ route('requests.reopen', $canvassRequest) }}" style="display:inline;">
                @csrf
                @method('PATCH')
                <button class="btn btn-primary" type="submit">Reopen request</button>
            </form>
        @endif
    @endif
@endsection

@section('content')
    @php($user = auth()->user())

    <div class="detail-hero">
        <div>
            <div class="row">
                <span class="reference">Request #{{ $canvassRequest->id }}</span>
                <span class="badge {{ $canvassRequest->isOpen() ? 'badge-approved' : 'badge-inactive' }}">
                    {{ $canvassRequest->status->label() }}
                </span>
                @if ($canvassRequest->isFulfilled())
                    <span class="badge badge-approved">Fulfilled</span>
                @endif
            </div>
            <h2 class="mt-1">{{ $canvassRequest->item->name }}</h2>
            <p class="muted small mt-1">
                {{ $canvassRequest->item->category ?? 'Item' }} &middot; per {{ $canvassRequest->item->unit }}
                @if ($canvassRequest->item->sku)
                    &middot; {{ $canvassRequest->item->sku }}
                @endif
            </p>
        </div>

        <div class="stack-sm" style="align-items: flex-start;">
            <span class="chip">Minimum {{ \App\Support\Money::format($canvassRequest->min_price) }} / {{ $canvassRequest->item->unit }}</span>
            <span class="chip">Quantity {{ rtrim(rtrim(number_format($canvassRequest->quantity, 2), '0'), '.') }} {{ $canvassRequest->item->unit }}</span>
            <span class="tiny muted">Requested by {{ $canvassRequest->requester->name }} &middot; {{ $canvassRequest->created_at->diffForHumans() }}</span>
        </div>
    </div>

    @if ($canvassRequest->notes)
        <div class="alert alert-info">
            <div>
                <strong>Notes from the head.</strong> {{ $canvassRequest->notes }}
            </div>
        </div>
    @endif

    @if ($user->isMember() && $canvassRequest->isOpen())
        <section class="hero" style="margin-bottom: 16px;">
            <h2>Canvass this item.</h2>
            <p>Compare nearby store prices and save the sheet for the head to review.</p>
            <div class="row">
                <a
                    class="btn btn-primary"
                    href="{{ route('canvass.item', ['item' => $canvassRequest->item_id, 'request' => $canvassRequest->id]) }}"
                >
                    Find nearby stores &rarr;
                </a>
            </div>
        </section>
    @endif

    @if ($user->isHead())
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Submissions</h2>
                    <p>Canvasses members have saved against this request.</p>
                </div>
                <span class="chip">{{ $canvassRequest->canvasses->count() }} total</span>
            </div>

            @if ($canvassRequest->canvasses->isEmpty())
                <div class="empty">
                    <h3>No submissions yet</h3>
                    <p>Members will appear here once they canvass this item.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Member</th>
                                <th>Stores</th>
                                <th>Lowest price</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($canvassRequest->canvasses as $canvass)
                                <tr>
                                    <td class="mono nowrap">{{ $canvass->reference_no }}</td>
                                    <td>{{ $canvass->user->name }}</td>
                                    <td>{{ $canvass->selections->count() }}</td>
                                    <td class="price-cell">{{ \App\Support\Money::format($canvass->lowestPrice()) }}</td>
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
            @endif
        </div>
    @endif
@endsection
