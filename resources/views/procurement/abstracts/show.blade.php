@extends('layouts.app')

@section('title', $abstract->number)

@section('actions')
    <a class="btn btn-outline" href="{{ route('abstracts.index') }}">&larr; All abstracts</a>
    <a class="btn btn-outline" href="{{ route('abstracts.print', $abstract) }}">Print abstract</a>
    @can('create', App\Models\PurchaseOrder::class)
        @if ($abstract->status === App\Enums\AbstractStatus::Approved)
            <form method="POST" action="{{ route('purchase-orders.generate') }}">
                @csrf
                <input type="hidden" name="abstract_id" value="{{ $abstract->id }}">
                <button class="btn btn-primary" type="submit">Generate purchase order</button>
            </form>
        @endif
    @endcan
    @can('submit', $abstract)
        <form method="POST" action="{{ route('abstracts.submit', $abstract) }}">
            @csrf
            <button class="btn btn-primary" type="submit">Submit for approval</button>
        </form>
    @endcan
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $abstract->number }}</h2>
            <p>
                RFQ {{ $abstract->rfq->number }} &middot;
                {{ $abstract->rfq->purchaseRequest->purpose }}
            </p>
        </div>
        <span class="badge {{ $abstract->status->badgeClass() }}">{{ $abstract->status->label() }}</span>
    </div>

    @if ($editable)
        <form method="POST" action="{{ route('abstracts.update', $abstract) }}">
            @csrf
            @method('PUT')
    @endif

            <div class="stack">
                @foreach ($comparison as $row)
                    @php
                        $rfqItem = $row['rfq_item'];
                    @endphp
                    <div class="card">
                        <div class="card-head">
                            <div>
                                <h3>{{ $rfqItem->item_name }}</h3>
                                <p>
                                    {{ rtrim(rtrim(number_format($rfqItem->quantity, 2), '0'), '.') }} {{ $rfqItem->unit }}
                                    @if ($rfqItem->specifications) &middot; {{ $rfqItem->specifications }} @endif
                                </p>
                            </div>
                            <div class="row">
                                @if ($row['lowest_price'] !== null)
                                    <span class="chip">Lowest {{ App\Support\Money::format($row['lowest_price']) }}</span>
                                @endif
                                @if ($row['lowest_compliant_price'] !== null)
                                    <span class="badge badge-approved">Lowest compliant {{ App\Support\Money::format($row['lowest_compliant_price']) }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr>
                                        @if ($editable)<th style="width: 42px;">Pick</th>@endif
                                        <th>Supplier</th>
                                        <th>Unit price</th>
                                        <th>Tax</th>
                                        <th>Subtotal</th>
                                        <th>Quotation total</th>
                                        <th>Lead time</th>
                                        <th>Payment terms</th>
                                        <th>Assessment</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($row['quotes'] as $quote)
                                        @php
                                            $isLowestCompliant = ! $quote['missing']
                                                && $quote['compliant']
                                                && $row['lowest_compliant_price'] !== null
                                                && (float) $quote['unit_price'] === (float) $row['lowest_compliant_price'];
                                        @endphp
                                        <tr @class(['table-warning' => $quote['expired'], 'table-muted' => $quote['missing']])>
                                            @if ($editable)
                                                <td>
                                                    @if ($quote['item'] && ! $quote['expired'])
                                                        <input type="radio"
                                                            name="selections[{{ $row['abstract_item']->id }}]"
                                                            value="{{ $quote['item']->id }}"
                                                            @checked($row['abstract_item']->selected_quotation_item_id === $quote['item']->id)>
                                                    @endif
                                                </td>
                                            @endif
                                            <td><strong>{{ $quote['quotation']->supplier->business_name }}</strong></td>
                                            <td>{{ $quote['unit_price'] !== null ? App\Support\Money::format($quote['unit_price']) : '—' }}</td>
                                            <td>{{ $quote['item'] ? App\Support\Money::format($quote['item']->tax_amount) : '—' }}</td>
                                            <td>{{ $quote['subtotal'] !== null ? App\Support\Money::format($quote['subtotal']) : '—' }}</td>
                                            <td>{{ App\Support\Money::format($quote['total']) }}</td>
                                            <td>{{ $quote['lead_time_days'] ?? '—' }} days</td>
                                            <td>{{ $quote['payment_terms'] ?: '—' }}</td>
                                            <td>
                                                @if ($quote['missing'])
                                                    <span class="badge badge-draft">No quote</span>
                                                @elseif ($quote['expired'])
                                                    <span class="badge badge-rejected">Expired</span>
                                                @elseif (! $quote['compliant'])
                                                    <span class="badge badge-rejected">Non-compliant</span>
                                                @elseif ($isLowestCompliant)
                                                    <span class="badge badge-approved">Lowest compliant</span>
                                                @else
                                                    <span class="badge badge-submitted">Higher</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($editable)
                <div class="card">
                    <div class="card-head"><h2>Award recommendation</h2></div>
                    <div class="card-body stack">
                        <div class="grid grid-2">
                            <div class="field">
                                <label for="award_type">Award type</label>
                                <select class="select" id="award_type" name="award_type">
                                    @foreach (App\Enums\AwardType::cases() as $option)
                                        <option value="{{ $option->value }}" @selected($abstract->award_type === $option)>{{ $option->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="recommendation">Recommended supplier(s)</label>
                                <input class="input" type="text" id="recommendation" name="recommendation"
                                    value="{{ old('recommendation', $abstract->recommendation) }}"
                                    placeholder="e.g. Villasis Office & School Supply">
                            </div>
                        </div>
                        <div class="field">
                            <label for="justification">Justification (required when not choosing the lowest compliant price)</label>
                            <textarea class="textarea" id="justification" name="justification" rows="3"
                                placeholder="Explain lead time, compliance, package cost or other factors">{{ old('justification', $abstract->justification) }}</textarea>
                        </div>
                        <button class="btn btn-primary" type="submit">Save recommendation</button>
                    </div>
                </div>
        </form>
    @else
        <div class="card">
            <div class="card-head"><h2>Recommendation</h2></div>
            <div class="card-body stack-sm small">
                <div class="row-between"><span class="muted">Award type</span><strong>{{ $abstract->award_type->label() }}</strong></div>
                <div class="row-between"><span class="muted">Recommended</span><strong>{{ $abstract->recommendation ?: '—' }}</strong></div>
                <div class="row-between"><span class="muted">Total awarded</span><strong>{{ App\Support\Money::format($abstract->total_amount) }}</strong></div>
                @if ($abstract->justification)
                    <div><span class="muted">Justification</span><br>{{ $abstract->justification }}</div>
                @endif
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-head"><h2>Award breakdown</h2></div>
        @if ($abstract->awards->isEmpty())
            <div class="card-body muted small">No supplier has been awarded yet.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Supplier</th><th>Line items</th><th>Amount</th></tr></thead>
                    <tbody>
                        @foreach ($abstract->awards as $award)
                            <tr>
                                <td><strong>{{ $award->supplier->business_name }}</strong></td>
                                <td>{{ $award->items->count() }}</td>
                                <td>{{ App\Support\Money::format($award->award_amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
