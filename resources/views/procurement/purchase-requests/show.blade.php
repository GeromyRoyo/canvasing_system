@extends('layouts.app')

@section('title', $purchase_request->number)

@section('actions')
    <a class="btn btn-outline" href="{{ route('purchase-requests.index') }}">&larr; All requests</a>
    @can('update', $purchase_request)
        <a class="btn btn-outline" href="{{ route('purchase-requests.edit', $purchase_request) }}">Edit</a>
    @endcan
    @can('submit', $purchase_request)
        <form method="POST" action="{{ route('purchase-requests.submit', $purchase_request) }}">
            @csrf
            <button class="btn btn-primary" type="submit">Submit for approval</button>
        </form>
    @endcan
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $purchase_request->number }}</h2>
            <p>
                {{ $purchase_request->purpose }} &middot; requested by {{ $purchase_request->requestor->name }}
            </p>
        </div>

        <div class="row">
            <span class="badge {{ $purchase_request->status->badgeClass() }}">
                {{ $purchase_request->status->label() }}
            </span>
            <span class="chip">{{ $purchase_request->department->name }}</span>
        </div>
    </div>

    <div class="split">
        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <div>
                        <h2>Requested items</h2>
                        <p>{{ $purchase_request->items->count() }} line items</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Specifications</th>
                                <th>Qty</th>
                                <th>Unit</th>
                                <th>Est. unit price</th>
                                <th>Est. total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($purchase_request->items as $item)
                                <tr>
                                    <td>
                                        <div class="cell-main">
                                            <strong>{{ $item->item_name }}</strong>
                                            @if ($item->category)
                                                <span class="muted small">{{ $item->category }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="small muted">{{ $item->specifications ?: '—' }}</td>
                                    <td>{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                                    <td>{{ $item->unit }}</td>
                                    <td>{{ App\Support\Money::format($item->estimated_unit_price) }}</td>
                                    <td><strong>{{ App\Support\Money::format($item->estimated_total) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-right"><strong>Estimated total</strong></td>
                                <td><strong>{{ App\Support\Money::format($purchase_request->estimated_total) }}</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            @if ($purchase_request->justification)
                <div class="card">
                    <div class="card-head"><h2>Justification</h2></div>
                    <div class="card-body small">{{ $purchase_request->justification }}</div>
                </div>
            @endif
        </div>

        <aside class="stack side-panel">
            <div class="card">
                <div class="card-head"><h2>Details</h2></div>
                <div class="card-body stack-sm small">
                    <div class="row-between"><span class="muted">Budget</span><strong>{{ $purchase_request->budget?->code ?? 'None' }}</strong></div>
                    <div class="row-between"><span class="muted">Required by</span><strong>{{ optional($purchase_request->required_date)->format('M d, Y') ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">Submitted</span><strong>{{ $purchase_request->submitted_at?->format('M d, Y h:i A') ?: '—' }}</strong></div>
                </div>
            </div>

            @can('approve', $purchase_request)
                <div class="card">
                    <div class="card-head"><h2>Approval decision</h2></div>
                    <div class="card-body stack-sm">
                        <form method="POST" action="{{ route('purchase-requests.approve', $purchase_request) }}">
                            @csrf
                            <div class="field">
                                <label for="approve_comments">Comments (optional)</label>
                                <textarea class="textarea" id="approve_comments" name="comments" rows="2"></textarea>
                            </div>
                            <button class="btn btn-primary" type="submit">Approve request</button>
                        </form>

                        <form method="POST" action="{{ route('purchase-requests.reject', $purchase_request) }}">
                            @csrf
                            <div class="field">
                                <label for="reject_comments">Reason for rejection</label>
                                <textarea class="textarea" id="reject_comments" name="comments" rows="2" required></textarea>
                            </div>
                            <button class="btn btn-outline" type="submit">Reject request</button>
                        </form>
                    </div>
                </div>
            @endcan

            @if ($purchase_request->approvals->isNotEmpty())
                <div class="card">
                    <div class="card-head"><h2>Decision history</h2></div>
                    <div class="card-body stack-sm small">
                        @foreach ($purchase_request->approvals as $record)
                            <div class="row-between">
                                <span>{{ $record->approver->name }} &middot; {{ $record->decision }}</span>
                                <span class="muted">{{ $record->acted_at?->format('M d, Y') }}</span>
                            </div>
                            @if ($record->comments)
                                <p class="muted">{{ $record->comments }}</p>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        </aside>
    </div>
@endsection
