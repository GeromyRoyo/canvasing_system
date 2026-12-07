@extends('layouts.app')

@section('title', 'Approval workflow')

@section('content')
    <div class="section-title">
        <div>
            <h2>Pending your approval</h2>
            <p class="muted small">Transactions assigned to your role at the current approval level.</p>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-head"><h2>Purchase requests</h2></div>
            @if ($pending['purchase_requests']->isEmpty())
                <div class="card-body muted small">Nothing waiting for you.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>PR number</th>
                                <th>Purpose</th>
                                <th>Department</th>
                                <th>Estimated total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pending['purchase_requests'] as $request)
                                <tr>
                                    <td><strong>{{ $request->number }}</strong></td>
                                    <td class="small">{{ $request->purpose }}</td>
                                    <td class="small">{{ $request->department->name }}</td>
                                    <td>{{ App\Support\Money::format($request->estimated_total) }}</td>
                                    <td><a href="{{ route('workflow-approvals.show', ['pr', $request->id]) }}">Review</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head"><h2>Abstracts of Canvass</h2></div>
            @if ($pending['abstracts']->isEmpty())
                <div class="card-body muted small">Nothing waiting for you.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Abstract</th>
                                <th>RFQ</th>
                                <th>Total awarded</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pending['abstracts'] as $abstract)
                                <tr>
                                    <td><strong>{{ $abstract->number }}</strong></td>
                                    <td class="small">{{ $abstract->rfq->number }}</td>
                                    <td>{{ App\Support\Money::format($abstract->total_amount) }}</td>
                                    <td><a href="{{ route('workflow-approvals.show', ['abstract', $abstract->id]) }}">Review</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
