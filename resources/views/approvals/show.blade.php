@extends('layouts.app')

@section('title', 'Review ' . $canvass->reference_no)

@section('actions')
    <a class="btn btn-outline" href="{{ route('approvals.index') }}">&larr; All approvals</a>
    <a class="btn btn-primary" href="{{ route('canvasses.file', $canvass) }}">Download PDF</a>
@endsection

@section('content')
    @php($file = $canvass->latestFile())
    @php($lowest = $canvass->lowestPrice())

    <div class="detail-hero">
        <div>
            <div class="row">
                <span class="reference">{{ $canvass->reference_no }}</span>
                @include('partials.status-badge', ['status' => $canvass->status])
            </div>
            <h2 class="mt-1">{{ $canvass->item->name }}</h2>
            <p class="muted small mt-1">
                {{ rtrim(rtrim(number_format($canvass->quantity, 2), '0'), '.') }} {{ $canvass->item->unit }}
                &middot; by {{ $canvass->user->name }}
                &middot; {{ $canvass->submitted_at?->format('M d, Y g:i A') }}
            </p>
        </div>

        <div class="stack-sm" style="align-items: flex-start;">
            <span class="chip">{{ $canvass->location_label ?: 'Location not set' }}</span>
            <span class="tiny muted">
                {{ number_format($canvass->latitude, 5) }}, {{ number_format($canvass->longitude, 5) }}
            </span>
        </div>
    </div>

    <div class="split">
        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <div>
                        <h2>Submitted comparison</h2>
                        <p>{{ $canvass->selections->count() }} stores, sorted from cheapest.</p>
                    </div>
                    <a class="btn btn-sm btn-ghost" href="{{ route('canvasses.show', $canvass) }}">Full record</a>
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Store</th>
                                <th>Distance</th>
                                <th>Price</th>
                                <th>Difference</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($canvass->selections->sortBy('price') as $selection)
                                <tr>
                                    <td>
                                        <div class="cell-main">
                                            <strong>{{ $selection->store->name }}</strong>
                                            <span>{{ $selection->store->fullAddress() }}</span>
                                        </div>
                                    </td>
                                    <td class="small nowrap">{{ number_format($selection->distance_km, 2) }} km</td>
                                    <td class="price-cell {{ $selection->price == $lowest ? 'is-best' : '' }}">
                                        {{ \App\Support\Money::format($selection->price) }}
                                    </td>
                                    <td class="small nowrap">
                                        @if ($selection->price == $lowest)
                                            <span class="badge badge-approved">Lowest</span>
                                        @else
                                            <span class="muted">
                                                +{{ \App\Support\Money::format((float) $selection->price - $lowest) }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="card-foot">
                    <div class="price-highlight">
                        <div class="price-box is-best">
                            <div class="label">Lowest</div>
                            <div class="value">{{ \App\Support\Money::format($canvass->lowestPrice()) }}</div>
                        </div>
                        <div class="price-box">
                            <div class="label">Average</div>
                            <div class="value">{{ \App\Support\Money::format($canvass->averagePrice()) }}</div>
                        </div>
                        <div class="price-box">
                            <div class="label">Highest</div>
                            <div class="value">{{ \App\Support\Money::format($canvass->highestPrice()) }}</div>
                        </div>
                        <div class="price-box is-save">
                            <div class="label">Potential savings</div>
                            <div class="value">{{ \App\Support\Money::format($canvass->potentialSavings()) }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <div>
                        <h2>Saved canvass file</h2>
                        <p>This is the file the member saved and submitted.</p>
                    </div>
                    @if ($file)
                        <span class="chip">v{{ $file->version }}</span>
                    @endif
                </div>

                @if ($file)
                    <iframe
                        class="pdf-frame"
                        src="{{ route('canvasses.preview', $canvass) }}"
                        title="Saved canvass PDF for {{ $canvass->reference_no }}"
                    ></iframe>

                    <div class="card-foot row-between">
                        <div class="file-card" style="border: 0; background: transparent; padding: 0;">
                            <span class="file-icon">PDF</span>
                            <div class="file-meta">
                                <strong>{{ $file->original_name }}</strong>
                                <span>
                                    {{ $file->humanSize() }}
                                    &middot; saved {{ $file->generated_at?->format('M d, Y g:i A') }}
                                </span>
                            </div>
                        </div>

                        <div class="row">
                            <a class="btn btn-sm btn-outline" href="{{ route('canvasses.preview', $canvass) }}" target="_blank" rel="noopener">
                                Open in new tab
                            </a>
                            <a class="btn btn-sm btn-primary" href="{{ route('canvasses.file', $canvass) }}">
                                Download
                            </a>
                        </div>
                    </div>
                @else
                    <div class="empty">
                        <h3>No saved file</h3>
                        <p>This canvass does not have a generated PDF yet.</p>
                    </div>
                @endif
            </div>
        </div>

        <aside class="stack">
            @if ($canvass->isPending())
                <div class="card decision-panel">
                    <div class="card-head">
                        <div>
                            <h2>Your decision</h2>
                            <p>Confirm the prices in the saved file first.</p>
                        </div>
                    </div>

                    <div class="card-body stack">
                        <form method="POST" action="{{ route('approvals.approve', $canvass) }}" class="stack">
                            @csrf
                            <div class="field">
                                <label for="approve-remarks">Remarks (optional)</label>
                                <textarea
                                    class="textarea"
                                    id="approve-remarks"
                                    name="remarks"
                                    rows="3"
                                    placeholder="e.g. Prices verified. Proceed with the lowest quote."
                                >{{ old('remarks') }}</textarea>
                            </div>
                            <button class="btn btn-primary btn-block" type="submit">Approve canvass</button>
                        </form>

                        <div class="divider"></div>

                        <form
                            method="POST"
                            action="{{ route('approvals.reject', $canvass) }}"
                            class="stack"
                            onsubmit="return confirm('Reject this canvass and send it back to the member?');"
                        >
                            @csrf
                            <div class="field">
                                <label for="reject-remarks">Reason for rejection</label>
                                <textarea
                                    class="textarea"
                                    id="reject-remarks"
                                    name="remarks"
                                    rows="3"
                                    placeholder="Explain what the member needs to correct."
                                >{{ old('remarks') }}</textarea>
                            </div>
                            <button class="btn btn-danger btn-block" type="submit">Reject canvass</button>
                        </form>

                        <p class="hint">
                            Approving confirms the saved PDF is correct. Rejection requires a reason so
                            the member knows what to fix.
                        </p>
                    </div>
                </div>
            @else
                <div class="card">
                    <div class="card-head">
                        <h2>Decision</h2>
                    </div>
                    <div class="card-body stack-sm">
                        <div class="row-between">
                            @include('partials.status-badge', ['status' => $canvass->status])
                            <span class="small muted">{{ $canvass->approved_at?->format('M d, Y g:i A') }}</span>
                        </div>
                        <p class="small">
                            Decided by <strong>{{ $canvass->approver?->name ?? 'a head' }}</strong>.
                        </p>
                        @if ($canvass->head_remarks)
                            <p class="small muted">“{{ $canvass->head_remarks }}”</p>
                        @endif
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-head">
                    <h2>Member notes</h2>
                </div>
                <div class="card-body">
                    <p class="small {{ $canvass->notes ? '' : 'muted' }}">
                        {{ $canvass->notes ?: 'The member did not add any notes.' }}
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>History</h2>
                </div>
                <div class="card-body">
                    <ul class="timeline">
                        <li class="is-submitted">
                            <div class="when">{{ $canvass->submitted_at?->format('M d, Y g:i A') }}</div>
                            <strong>Submitted for approval</strong>
                            <p class="muted">{{ $canvass->user->name }}</p>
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
                    </ul>
                </div>
            </div>
        </aside>
    </div>
@endsection
