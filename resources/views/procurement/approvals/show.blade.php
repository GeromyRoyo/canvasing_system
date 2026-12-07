@extends('layouts.app')

@section('title', 'Review '.$approvable->number)

@section('actions')
    <a class="btn btn-outline" href="{{ route('workflow-approvals.index') }}">&larr; Pending approvals</a>
@endsection

@section('content')
    @php
        $approvedSteps = $records->filter(fn ($record) => $record->decision === App\Enums\ApprovalDecision::Approved)->count();
    @endphp

    <div class="page-head">
        <div>
            <h2>{{ $approvable->number }}</h2>
            <p>
                {{ $type === 'pr' ? 'Purchase request' : 'Abstract of Canvass' }}
                @if ($type === 'pr') &middot; {{ $approvable->purpose }} @endif
            </p>
        </div>
        <span class="badge badge-submitted">{{ App\Support\Money::format($amount) }}</span>
    </div>

    <div class="split">
        <div class="stack">
            @if ($type === 'pr')
                <div class="card">
                    <div class="card-head"><h2>Requested items</h2></div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Est. total</th></tr></thead>
                            <tbody>
                                @foreach ($approvable->items as $item)
                                    <tr>
                                        <td><strong>{{ $item->item_name }}</strong></td>
                                        <td>{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                                        <td>{{ $item->unit }}</td>
                                        <td>{{ App\Support\Money::format($item->estimated_total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head"><h2>Budget check</h2></div>
                    <div class="card-body stack-sm small">
                        <div class="row-between"><span class="muted">Department</span><strong>{{ $approvable->department->name }}</strong></div>
                        <div class="row-between"><span class="muted">Budget</span><strong>{{ $approvable->budget?->code ?? 'None' }}</strong></div>
                        <div class="row-between"><span class="muted">Remaining before approval</span><strong>{{ App\Support\Money::format($approvable->budget?->remainingAmount() ?? 0) }}</strong></div>
                        <div class="row-between"><span class="muted">Estimated total</span><strong>{{ App\Support\Money::format($approvable->estimated_total) }}</strong></div>
                        <div class="row-between"><span class="muted">Requestor</span><strong>{{ $approvable->requestor->name }}</strong></div>
                    </div>
                </div>
            @else
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Recommendation</h2>
                            <p>{{ $approvable->rfq->purchaseRequest->purpose }}</p>
                        </div>
                        <a class="btn btn-sm btn-outline" href="{{ route('abstracts.print', $approvable) }}">Print abstract</a>
                    </div>
                    <div class="card-body stack-sm small">
                        <div class="row-between"><span class="muted">Recommended</span><strong>{{ $approvable->recommendation ?: '—' }}</strong></div>
                        <div class="row-between"><span class="muted">Award type</span><strong>{{ $approvable->award_type->label() }}</strong></div>
                        <div class="row-between"><span class="muted">Total awarded</span><strong>{{ App\Support\Money::format($approvable->total_amount) }}</strong></div>
                        @if ($approvable->justification)
                            <div><span class="muted">Justification</span><br>{{ $approvable->justification }}</div>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-head"><h2>Awarded suppliers</h2></div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Supplier</th><th>Items</th><th>Amount</th></tr></thead>
                            <tbody>
                                @foreach ($approvable->awards as $award)
                                    <tr>
                                        <td><strong>{{ $award->supplier->business_name }}</strong></td>
                                        <td>{{ $award->items->count() }}</td>
                                        <td>{{ App\Support\Money::format($award->award_amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <aside class="stack side-panel">
            <div class="card">
                <div class="card-head"><h2>Approval levels</h2></div>
                <div class="card-body stack-sm small">
                    @foreach ($steps as $index => $step)
                        @php
                            $state = $index < $approvedSteps
                                ? 'Approved'
                                : ($index === $approvedSteps ? 'Current' : 'Pending');
                        @endphp
                        <div class="row-between">
                            <span>{{ $index + 1 }}. {{ $step->label }} <span class="muted">({{ str_replace('_', ' ', $step->role) }})</span></span>
                            <span class="badge {{ $state === 'Approved' ? 'badge-approved' : ($state === 'Current' ? 'badge-submitted' : 'badge-draft') }}">
                                {{ $state }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h2>Decision history</h2></div>
                <div class="card-body stack-sm small">
                    @forelse ($records as $record)
                        <div class="row-between">
                            <span><strong>{{ $record->approver->name }}</strong> &middot; {{ $record->decision->label() }}</span>
                            <span class="muted">{{ $record->acted_at?->format('M d, Y h:i A') }}</span>
                        </div>
                        @if ($record->comments)
                            <p class="muted">{{ $record->comments }}</p>
                        @endif
                    @empty
                        <p class="muted">No decisions recorded yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h2>Your decision</h2></div>
                <form method="POST" action="{{ route('workflow-approvals.decide', [$type, $approvable->id]) }}" class="card-body stack-sm">
                    @csrf
                    <div class="field">
                        <label><input type="radio" name="decision" value="approved" required> Approve</label>
                    </div>
                    <div class="field">
                        <label><input type="radio" name="decision" value="returned"> Return for revision</label>
                    </div>
                    <div class="field">
                        <label><input type="radio" name="decision" value="rejected"> Reject</label>
                    </div>
                    <div class="field">
                        <label for="comments">Comments</label>
                        <textarea class="textarea" id="comments" name="comments" rows="3"
                            placeholder="Optional for approval, required for rejection or revision"></textarea>
                    </div>
                    <button class="btn btn-primary" type="submit">Submit decision</button>
                </form>
            </div>
        </aside>
    </div>
@endsection
