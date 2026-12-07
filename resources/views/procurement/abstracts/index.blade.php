@extends('layouts.app')

@section('title', 'Abstract of Canvass')

@section('content')
    <div class="section-title">
        <div>
            <h2>Abstracts of Canvass</h2>
            <p class="muted small">Side-by-side supplier price comparisons and award recommendations.</p>
        </div>
    </div>

    <div class="card">
        @if ($abstracts->isEmpty())
            <div class="empty">
                <h3>No abstracts yet</h3>
                <p>Open a sent RFQ and choose "Generate Abstract".</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Abstract</th>
                            <th>RFQ</th>
                            <th>Purchase request</th>
                            <th>Award type</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($abstracts as $abstract)
                            <tr>
                                <td><strong>{{ $abstract->number }}</strong></td>
                                <td>{{ $abstract->rfq->number }}</td>
                                <td class="small">{{ $abstract->rfq->purchaseRequest->number }}</td>
                                <td>{{ $abstract->award_type->label() }}</td>
                                <td>{{ App\Support\Money::format($abstract->total_amount) }}</td>
                                <td>
                                    <span class="badge {{ $abstract->status->badgeClass() }}">{{ $abstract->status->label() }}</span>
                                </td>
                                <td class="small">
                                    <a href="{{ route('abstracts.show', $abstract) }}">View</a>
                                    <span class="muted">&middot;</span>
                                    <a href="{{ route('abstracts.print', $abstract) }}">Print</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $abstracts])
        @endif
    </div>
@endsection
