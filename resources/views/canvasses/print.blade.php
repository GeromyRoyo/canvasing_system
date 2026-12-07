@extends('layouts.print')

@section('title', 'Canvass sheet ' . $canvass->reference_no)

@php($lowest = $canvass->lowestPrice())

@section('content')
    <div class="sheet-head">
        <div>
            <div class="org-name">{{ config('canvass.org_name') }}</div>
            <div class="doc-title">Canvass Sheet</div>
            <div class="doc-sub">Store price comparison for procurement</div>
        </div>
        <div class="doc-ref">
            <strong>{{ $canvass->reference_no }}</strong>
            <div class="status-stamp">{{ $canvass->status->label() }}</div>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-item">
            <div class="k">Item canvassed</div>
            <div class="v">{{ $canvass->item->name }}</div>
        </div>
        <div class="meta-item">
            <div class="k">Quantity</div>
            <div class="v">
                {{ rtrim(rtrim(number_format($canvass->quantity, 2), '0'), '.') }}
                {{ $canvass->item->unit }}
            </div>
        </div>
        <div class="meta-item">
            <div class="k">Requested by</div>
            <div class="v">{{ $canvass->user->name }}</div>
        </div>
        <div class="meta-item">
            <div class="k">Date submitted</div>
            <div class="v">{{ $canvass->submitted_at?->format('F d, Y g:i A') }}</div>
        </div>
        <div class="meta-item">
            <div class="k">Location</div>
            <div class="v">{{ $canvass->location_label ?: 'Not set' }}</div>
        </div>
        <div class="meta-item">
            <div class="k">Coordinates</div>
            <div class="v">{{ number_format($canvass->latitude, 5) }}, {{ number_format($canvass->longitude, 5) }}</div>
        </div>
    </div>

    <table class="sheet-table">
        <thead>
            <tr>
                <th style="width: 30px;">#</th>
                <th>Store</th>
                <th>Address</th>
                <th style="width: 60px;">Distance</th>
                <th style="width: 90px;" class="num">Price / {{ $canvass->item->unit }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($canvass->selections->sortBy('price') as $selection)
                <tr class="{{ $selection->price == $lowest ? 'best-row' : '' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        {{ $selection->store->name }}
                        @if ($selection->price == $lowest)
                            <span class="tag-best">Lowest</span>
                        @endif
                    </td>
                    <td>{{ $selection->store->fullAddress() }}</td>
                    <td class="num">{{ number_format($selection->distance_km, 2) }} km</td>
                    <td class="num">{{ \App\Support\Money::format($selection->price) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-table">
        <tr>
            <td>Lowest price</td>
            <td>{{ \App\Support\Money::format($canvass->lowestPrice()) }}</td>
        </tr>
        <tr>
            <td>Average price</td>
            <td>{{ \App\Support\Money::format($canvass->averagePrice()) }}</td>
        </tr>
        <tr>
            <td>Highest price</td>
            <td>{{ \App\Support\Money::format($canvass->highestPrice()) }}</td>
        </tr>
        <tr>
            <td>Potential savings (highest &minus; lowest &times; quantity)</td>
            <td>{{ \App\Support\Money::format($canvass->potentialSavings()) }}</td>
        </tr>
    </table>

    @if ($canvass->notes)
        <div class="notes">
            <strong>Member notes</strong>
            {{ $canvass->notes }}
        </div>
    @endif

    @if ($canvass->head_remarks)
        <div class="notes">
            <strong>Head remarks ({{ $canvass->status->label() }})</strong>
            {{ $canvass->head_remarks }}
        </div>
    @endif

    <div class="signatures">
        <div class="signature">
            <div class="line"></div>
            <div class="name">{{ $canvass->user->name }}</div>
            <div class="role">Prepared by (Member)</div>
        </div>
        <div class="signature">
            <div class="line"></div>
            <div class="name">{{ $canvass->approver?->name ?? '____________________' }}</div>
            <div class="role">
                {{ $canvass->isApproved() ? 'Approved by (Head)' : 'Reviewed by (Head)' }}
            </div>
        </div>
    </div>

    <div class="sheet-foot">
        <span>Generated {{ now()->format('F d, Y g:i A') }} &middot; {{ $canvass->reference_no }}</span>
        <span>{{ config('canvass.org_name') }} &middot; Canvassing System</span>
    </div>
@endsection
