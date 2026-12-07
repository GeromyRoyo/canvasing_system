<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 9px; color: #0f172a; margin: 24px; }
        .head { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 12px; }
        .org { font-size: 13px; font-weight: bold; }
        .report-title { font-size: 11px; color: #475569; margin-top: 4px; }
        .meta { text-align: right; color: #475569; font-size: 8px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; text-transform: uppercase; font-size: 8px; }
        tbody tr:nth-child(even) td { background: #f8fafc; }
        .foot { margin-top: 12px; color: #64748b; font-size: 8px; }
    </style>
</head>
<body>
    <div class="head">
        <div>
            <div class="org">{{ config('canvass.org_name') }}</div>
            <div class="report-title">{{ $report['title'] }}</div>
        </div>
        <div class="meta">
            @foreach ($report['meta'] as $key => $value)
                <div>{{ $key }}: {{ $value }}</div>
            @endforeach
        </div>
    </div>

    @if (count($report['rows']) === 0)
        <p>No records found for the selected filters.</p>
    @else
        <table>
            <thead>
                <tr>
                    @foreach ($report['columns'] as $column)
                        <th>{{ $column['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($report['rows'] as $row)
                    <tr>
                        @foreach ($report['columns'] as $column)
                            <td>{{ $row[$column['key']] ?? '—' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="foot">Generated {{ $generatedAt->format('F d, Y h:i A') }} · {{ config('canvass.org_name') }}</div>
</body>
</html>
