@extends('layouts.app')

@section('title', 'Canvass ' . $canvass->reference_no)

@section('actions')
    <a class="btn btn-outline" href="{{ route('canvasses.print', $canvass) }}" target="_blank" rel="noopener">Print sheet</a>
    <a class="btn btn-primary" href="{{ route('canvasses.file', $canvass) }}">Download PDF</a>
@endsection

@section('content')
    @php($file = $canvass->latestFile())
    @php($isHead = auth()->user()->isHead())

    <div class="detail-hero">
        <div>
            <div class="row">
                <span class="reference">{{ $canvass->reference_no }}</span>
                @include('partials.status-badge', ['status' => $canvass->status])
            </div>
            <h2 class="mt-1">{{ $canvass->item->name }}</h2>
            <p class="muted small mt-1">
                {{ rtrim(rtrim(number_format($canvass->quantity, 2), '0'), '.') }} {{ $canvass->item->unit }}
                &middot; requested by {{ $canvass->user->name }}
                &middot; {{ $canvass->submitted_at?->format('M d, Y g:i A') }}
            </p>
        </div>

        <div class="stack-sm" style="align-items: flex-start;">
            <span class="chip">{{ $canvass->location_label ?: 'Location not set' }}</span>
            <span class="tiny muted">
                {{ number_format($canvass->latitude, 5) }}, {{ number_format($canvass->longitude, 5) }}
            </span>
            @if ($isHead && $canvass->isPending())
                <a class="btn btn-sm btn-primary" href="{{ route('approvals.show', $canvass) }}">Review &amp; decide</a>
            @endif
            @if (! $isHead && $canvass->isRejected())
                <a
                    class="btn btn-sm btn-outline"
                    href="{{ route('canvass.item', ['item' => $canvass->item_id, 'lat' => $canvass->latitude, 'lng' => $canvass->longitude, 'label' => $canvass->location_label]) }}"
                >
                    Canvass again
                </a>
            @endif
        </div>
    </div>

    @if ($canvass->request)
        <div class="alert alert-info">
            <div>
                <strong>Head request:</strong>
                minimum price {{ \App\Support\Money::format($canvass->request->min_price) }} per {{ $canvass->item->unit }}
                for {{ rtrim(rtrim(number_format($canvass->request->quantity, 2), '0'), '.') }} {{ $canvass->item->unit }}.
                Lowest price found: {{ \App\Support\Money::format($canvass->lowestPrice()) }}
                ({{ $canvass->lowestPrice() <= $canvass->request->min_price ? 'within target' : 'above target' }}).
            </div>
        </div>
    @endif

    <div class="price-highlight">
        <div class="price-box is-best">
            <div class="label">Lowest price</div>
            <div class="value">{{ \App\Support\Money::format($canvass->lowestPrice()) }}</div>
        </div>
        <div class="price-box">
            <div class="label">Average price</div>
            <div class="value">{{ \App\Support\Money::format($canvass->averagePrice()) }}</div>
        </div>
        <div class="price-box">
            <div class="label">Highest price</div>
            <div class="value">{{ \App\Support\Money::format($canvass->highestPrice()) }}</div>
        </div>
        <div class="price-box is-save">
            <div class="label">Potential savings</div>
            <div class="value">{{ \App\Support\Money::format($canvass->potentialSavings()) }}</div>
            <div class="tiny muted">
                on {{ rtrim(rtrim(number_format($canvass->quantity, 2), '0'), '.') }} {{ $canvass->item->unit }}
            </div>
        </div>
    </div>

    <div class="split">
        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <div>
                        <h2>Compared stores</h2>
                        <p>{{ $canvass->selections->count() }} stores selected by the member.</p>
                    </div>
                    <span class="chip">per {{ $canvass->item->unit }}</span>
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Store</th>
                                <th>Distance</th>
                                <th>Price</th>
                                <th>Difference</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($canvass->selections->sortBy('price') as $selection)
                                <tr>
                                    <td class="muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="cell-main">
                                            <strong>{{ $selection->store->name }}</strong>
                                            <span>{{ $selection->store->fullAddress() }}</span>
                                        </div>
                                    </td>
                                    <td class="small nowrap">{{ number_format($selection->distance_km, 2) }} km</td>
                                    <td class="price-cell {{ $selection->price == $canvass->lowestPrice() ? 'is-best' : '' }}">
                                        {{ \App\Support\Money::format($selection->price) }}
                                    </td>
                                    <td class="small nowrap">
                                        @if ($selection->price == $canvass->lowestPrice())
                                            <span class="badge badge-approved">Lowest</span>
                                        @else
                                            <span class="muted">
                                                +{{ \App\Support\Money::format((float) $selection->price - $canvass->lowestPrice()) }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>Notes</h2>
                </div>
                <div class="card-body stack">
                    <div>
                        <span class="label">From the member</span>
                        <p class="small {{ $canvass->notes ? '' : 'muted' }}">
                            {{ $canvass->notes ?: 'No notes were added.' }}
                        </p>
                    </div>

                    @if ($canvass->head_remarks)
                        <div class="divider"></div>
                        <div>
                            <span class="label">Head remarks</span>
                            <p class="small">{{ $canvass->head_remarks }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <aside class="stack">
            <div class="card">
                <div class="card-head">
                    <div>
                        <h2>Saved file</h2>
                        <p>The head reviews this snapshot.</p>
                    </div>
                    @if ($file)
                        <span class="chip">v{{ $file->version }}</span>
                    @endif
                </div>

                <div class="card-body stack-sm">
                    @if ($file)
                        <div class="file-card">
                            <span class="file-icon">PDF</span>
                            <div class="file-meta">
                                <strong>{{ $file->original_name }}</strong>
                                <span>
                                    {{ $file->humanSize() }}
                                    &middot; {{ $file->generated_at?->format('M d, Y g:i A') }}
                                </span>
                            </div>
                        </div>

                        <div class="row">
                            <a class="btn btn-sm btn-outline" href="{{ route('canvasses.preview', $canvass) }}" target="_blank" rel="noopener">
                                View file
                            </a>
                            <a class="btn btn-sm btn-primary" href="{{ route('canvasses.file', $canvass) }}">
                                Download
                            </a>
                        </div>
                    @else
                        <p class="small muted">No PDF has been generated for this canvass.</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>Decision</h2>
                </div>

                <div class="card-body stack-sm">
                    @if ($canvass->isPending())
                        @if ($isHead)
                            <p class="small">
                                This canvass is waiting for your decision. Open the review page to
                                approve or reject it with remarks.
                            </p>
                            <a class="btn btn-primary btn-block" href="{{ route('approvals.show', $canvass) }}">
                                Review saved file
                            </a>
                        @else
                            <p class="small muted">
                                Waiting for the head to review the saved file. You will see the decision here.
                            </p>
                        @endif
                    @else
                        <div class="row-between">
                            @include('partials.status-badge', ['status' => $canvass->status])
                            <span class="small muted">{{ $canvass->approved_at?->format('M d, Y g:i A') }}</span>
                        </div>
                        <p class="small">
                            Decided by <strong>{{ $canvass->approver?->name ?? 'the head' }}</strong>.
                        </p>
                        @if ($canvass->head_remarks)
                            <p class="small muted">“{{ $canvass->head_remarks }}”</p>
                        @endif
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>Approval history</h2>
                </div>
                <div class="card-body">
                    <ul class="timeline">
                        <li class="is-submitted">
                            <div class="when">{{ $canvass->submitted_at?->format('M d, Y g:i A') }}</div>
                            <strong>Submitted for approval</strong>
                            <p class="muted">{{ $canvass->user->name }} saved the canvass sheet.</p>
                        </li>

                        @foreach ($canvass->approvals as $approval)
                            <li class="is-{{ $approval->action->value }}">
                                <div class="when">{{ $approval->created_at?->format('M d, Y g:i A') }}</div>
                                <strong>{{ $approval->action->label() }} by {{ $approval->head->name }}</strong>
                                @if ($approval->remarks)
                                    <p class="muted">{{ $approval->remarks }}</p>
                                @endif
                            </li>
                        @endforeach

                        @if ($canvass->isPending())
                            <li>
                                <div class="when">Pending</div>
                                <strong>Waiting for the head</strong>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
        </aside>
    </div>
@endsection
