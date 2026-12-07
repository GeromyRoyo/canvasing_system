<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Canvass sheet') · {{ config('canvass.org_name') }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #e2e8f0;
            color: #0f172a;
            font-family: "Segoe UI", system-ui, Arial, sans-serif;
            font-size: 12px;
            line-height: 1.45;
        }

        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 20px;
            background: #0f172a;
            color: #cbd5e1;
            font-size: 12px;
        }

        .print-toolbar a {
            color: #e2e8f0;
            text-decoration: none;
            font-weight: 600;
        }

        .print-toolbar .toolbar-actions {
            display: flex;
            gap: 8px;
        }

        .print-toolbar button,
        .print-toolbar .btn {
            padding: 7px 13px;
            border-radius: 7px;
            border: 1px solid #334155;
            background: #1e293b;
            color: #fff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .print-toolbar button:hover,
        .print-toolbar .btn:hover {
            background: #334155;
            color: #fff;
        }

        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 22px auto 40px;
            padding: 14mm 15mm;
            background: #fff;
            box-shadow: 0 18px 50px rgba(15, 23, 42, .25);
        }

        .sheet-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #0f172a;
        }

        .org-name {
            font-size: 15px;
            font-weight: 800;
            letter-spacing: .02em;
            text-transform: uppercase;
        }

        .doc-title {
            margin-top: 2px;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .doc-sub {
            margin-top: 3px;
            font-size: 10.5px;
            color: #475569;
        }

        .doc-ref {
            text-align: right;
            font-size: 10.5px;
            color: #475569;
        }

        .doc-ref strong {
            display: block;
            font-size: 13px;
            color: #0f172a;
            font-family: Consolas, monospace;
        }

        .status-stamp {
            display: inline-block;
            margin-top: 6px;
            padding: 2px 9px;
            border: 1px solid #0f172a;
            border-radius: 3px;
            font-size: 9.5px;
            font-weight: 800;
            letter-spacing: .1em;
            text-transform: uppercase;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 24px;
            margin: 16px 0 18px;
        }

        .meta-item .k {
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: #64748b;
        }

        .meta-item .v {
            font-size: 11.5px;
            font-weight: 600;
        }

        table.sheet-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        table.sheet-table th {
            padding: 7px 8px;
            text-align: left;
            background: #0f172a;
            color: #fff;
            font-size: 8.5px;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        table.sheet-table td {
            padding: 7px 8px;
            border-bottom: 1px solid #cbd5e1;
            vertical-align: top;
        }

        table.sheet-table tbody tr:nth-child(even) td {
            background: #f8fafc;
        }

        .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .best-row td {
            font-weight: 700;
        }

        .tag-best {
            display: inline-block;
            margin-left: 5px;
            padding: 0 5px;
            border-radius: 3px;
            background: #d1fae5;
            color: #047857;
            font-size: 8px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .summary-table {
            width: 100%;
            margin-top: 16px;
            border-collapse: collapse;
            font-size: 11px;
        }

        .summary-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-table td:last-child {
            text-align: right;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .notes {
            margin-top: 16px;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 10.5px;
        }

        .notes strong {
            display: block;
            margin-bottom: 3px;
            font-size: 8.5px;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: #64748b;
        }

        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 44px;
        }

        .signature .line {
            height: 34px;
            border-bottom: 1px solid #0f172a;
        }

        .signature .name {
            margin-top: 5px;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
        }

        .signature .role {
            font-size: 9px;
            color: #64748b;
            text-align: center;
        }

        .sheet-foot {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            margin-top: 26px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 8.5px;
            color: #64748b;
        }

        @page {
            size: A4;
            margin: 11mm;
        }

        @media print {
            body {
                background: #fff;
            }

            .print-toolbar {
                display: none !important;
            }

            .sheet {
                width: auto;
                min-height: 0;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <a href="{{ url()->previous() }}">&larr; Back</a>
        <div class="toolbar-actions">
            @hasSection('toolbar')
                @yield('toolbar')
            @endif
            <button type="button" onclick="window.print()">Print / Save as PDF</button>
        </div>
    </div>

    <main class="sheet">
        @yield('content')
    </main>
</body>
</html>
