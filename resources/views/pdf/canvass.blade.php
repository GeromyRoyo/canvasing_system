@php($lowest = $canvass->lowestPrice())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Canvass Sheet {{ $canvass->reference_no }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            color: #0f172a;
            line-height: 1.45;
        }

        .org {
            font-size: 12px;
            font-weight: bold;
            letter-spacing: .5px;
            text-transform: uppercase;
            color: #115e59;
        }

        .title {
            margin-top: 2px;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .subtitle {
            margin-top: 1px;
            font-size: 9px;
            color: #64748b;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
        }

        .header-table td {
            vertical-align: top;
            padding-bottom: 8px;
        }

        .right { text-align: right; }

        .ref {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 12px;
            font-weight: bold;
        }

        .stamp {
            display: inline-block;
            margin-top: 5px;
            padding: 2px 8px;
            border: 1px solid #0f172a;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .meta {
            width: 100%;
            margin-top: 12px;
            border-collapse: collapse;
        }

        .meta td {
            width: 50%;
            padding: 3px 0;
            vertical-align: top;
        }

        .meta .k {
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: .8px;
            text-transform: uppercase;
            color: #64748b;
        }

        .meta .v {
            font-size: 10px;
            font-weight: bold;
        }

        .stores {
            width: 100%;
            margin-top: 12px;
            border-collapse: collapse;
        }

        .stores th {
            padding: 6px 7px;
            background: #0f172a;
            color: #ffffff;
            font-size: 7.5px;
            letter-spacing: .6px;
            text-transform: uppercase;
            text-align: left;
        }

        .stores td {
            padding: 6px 7px;
            border-bottom: 1px solid #cbd5e1;
            vertical-align: top;
        }

        .stores tr.alt td {
            background: #f8fafc;
        }

        .best td {
            font-weight: bold;
        }

        .tag {
            padding: 1px 4px;
            background: #d1fae5;
            color: #047857;
            font-size: 6.5px;
            font-weight: bold;
            letter-spacing: .5px;
            text-transform: uppercase;
        }

        .num {
            text-align: right;
            white-space: nowrap;
        }

        .summary {
            width: 52%;
            margin-top: 12px;
            margin-left: 48%;
            border-collapse: collapse;
        }

        .summary td {
            padding: 4px 7px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 9px;
        }

        .summary td.value {
            text-align: right;
            font-weight: bold;
        }

        .notes {
            margin-top: 12px;
            padding: 7px 9px;
            border: 1px solid #cbd5e1;
            font-size: 9px;
        }

        .notes .k {
            font-size: 7px;
            font-weight: bold;
            letter-spacing: .8px;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 2px;
        }

        .signatures {
            width: 100%;
            margin-top: 38px;
            border-collapse: collapse;
        }

        .signatures td {
            width: 50%;
            padding: 0 22px;
            vertical-align: bottom;
        }

        .sig-line {
            border-bottom: 1px solid #0f172a;
            height: 26px;
        }

        .sig-name {
            margin-top: 4px;
            text-align: center;
            font-size: 9px;
            font-weight: bold;
        }

        .sig-role {
            text-align: center;
            font-size: 7.5px;
            color: #64748b;
        }

        .footer {
            margin-top: 20px;
            padding-top: 6px;
            border-top: 1px solid #cbd5e1;
            font-size: 7.5px;
            color: #64748b;
        }

        .footer .right {
            float: right;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 68%;">
                <div class="org">{{ config('canvass.org_name') }}</div>
                <div class="title">Canvass Sheet</div>
                <div class="subtitle">Store price comparison for procurement</div>
            </td>
            <td class="right" style="width: 32%;">
                <div class="ref">{{ $canvass->reference_no }}</div>
                <div class="stamp">{{ $canvass->status->label() }}</div>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td>
                <div class="k">Item canvassed</div>
                <div class="v">{{ $canvass->item->name }}</div>
            </td>
            <td>
                <div class="k">Quantity</div>
                <div class="v">
                    {{ rtrim(rtrim(number_format($canvass->quantity, 2), '0'), '.') }}
                    {{ $canvass->item->unit }}
                </div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="k">Requested by</div>
                <div class="v">{{ $canvass->user->name }}</div>
            </td>
            <td>
                <div class="k">Date submitted</div>
                <div class="v">{{ $canvass->submitted_at?->format('F d, Y g:i A') }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="k">Location</div>
                <div class="v">{{ $canvass->location_label ?: 'Not set' }}</div>
            </td>
            <td>
                <div class="k">Coordinates</div>
                <div class="v">{{ number_format($canvass->latitude, 5) }}, {{ number_format($canvass->longitude, 5) }}</div>
            </td>
        </tr>
        @if ($canvass->request)
            <tr>
                <td>
                    <div class="k">Head's minimum price</div>
                    <div class="v">{{ \App\Support\Money::format($canvass->request->min_price) }} per {{ $canvass->item->unit }}</div>
                </td>
                <td>
                    <div class="k">Lowest price vs target</div>
                    <div class="v">
                        {{ $lowest <= $canvass->request->min_price ? 'Within target' : 'Above target' }}
                    </div>
                </td>
            </tr>
        @endif
    </table>

    <table class="stores">
        <thead>
            <tr>
                <th style="width: 26px;">#</th>
                <th>Store</th>
                <th>Address</th>
                <th style="width: 55px;" class="num">Distance</th>
                <th style="width: 80px;" class="num">Price / {{ $canvass->item->unit }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($canvass->selections->sortBy('price') as $selection)
                <tr class="{{ $loop->even ? 'alt' : '' }} {{ $selection->price == $lowest ? 'best' : '' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        {{ $selection->store->name }}
                        @if ($selection->price == $lowest)
                            <span class="tag">Lowest</span>
                        @endif
                    </td>
                    <td>{{ $selection->store->fullAddress() }}</td>
                    <td class="num">{{ number_format($selection->distance_km, 2) }} km</td>
                    <td class="num">{{ \App\Support\Money::format($selection->price) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>Lowest price</td>
            <td class="value">{{ \App\Support\Money::format($canvass->lowestPrice()) }}</td>
        </tr>
        <tr>
            <td>Average price</td>
            <td class="value">{{ \App\Support\Money::format($canvass->averagePrice()) }}</td>
        </tr>
        <tr>
            <td>Highest price</td>
            <td class="value">{{ \App\Support\Money::format($canvass->highestPrice()) }}</td>
        </tr>
        <tr>
            <td>Potential savings</td>
            <td class="value">{{ \App\Support\Money::format($canvass->potentialSavings()) }}</td>
        </tr>
    </table>

    @if ($canvass->notes)
        <div class="notes">
            <div class="k">Member notes</div>
            {{ $canvass->notes }}
        </div>
    @endif

    @if ($canvass->head_remarks)
        <div class="notes">
            <div class="k">Head remarks ({{ $canvass->status->label() }})</div>
            {{ $canvass->head_remarks }}
        </div>
    @endif

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line"></div>
                <div class="sig-name">{{ $canvass->user->name }}</div>
                <div class="sig-role">Prepared by (Member)</div>
            </td>
            <td>
                <div class="sig-line"></div>
                <div class="sig-name">{{ $canvass->approver?->name ?? '________________' }}</div>
                <div class="sig-role">
                    {{ $canvass->isApproved() ? 'Approved by (Head)' : 'Reviewed by (Head)' }}
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        <span>Generated {{ $generatedAt->format('F d, Y g:i A') }} by {{ $generatedBy->name }}</span>
        <span class="right">{{ $canvass->reference_no }} &middot; {{ config('canvass.org_name') }}</span>
    </div>
</body>
</html>
