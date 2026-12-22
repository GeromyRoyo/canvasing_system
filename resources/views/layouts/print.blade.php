<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Printable document')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        body { background: #e2e8f0; }
        .print-toolbar {
            position: sticky; top: 0; z-index: 5;
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; flex-wrap: wrap;
            padding: 12px 24px; background: #0f172a; color: #e2e8f0;
        }
        .print-toolbar .row { gap: 8px; }
        .print-sheet {
            width: 210mm; min-height: 297mm; margin: 24px auto 48px;
            padding: 18mm 16mm; background: #fff;
            box-shadow: 0 20px 50px -25px rgba(15, 23, 42, .45);
            color: #111827; font-family: "Times New Roman", Georgia, serif; font-size: 12pt; line-height: 1.5;
        }
        .print-sheet.landscape { width: 297mm; min-height: 210mm; }
        .doc-head { text-align: center; border-bottom: 2px solid #0f766e; padding-bottom: 10px; margin-bottom: 18px; }
        .doc-head .org { font-size: 16pt; font-weight: bold; letter-spacing: .02em; }
        .doc-head .addr { font-size: 9.5pt; color: #475569; }
        .doc-title { text-align: center; font-size: 13pt; font-weight: bold; text-transform: uppercase; letter-spacing: .08em; margin: 16px 0; }
        .doc-meta { display: flex; justify-content: space-between; gap: 20px; font-size: 10pt; margin-bottom: 14px; }
        .doc-sheet-table { width: 100%; border-collapse: collapse; font-size: 9.5pt; margin: 12px 0; }
        .doc-sheet-table th, .doc-sheet-table td { border: 1px solid #94a3b8; padding: 6px 7px; vertical-align: top; }
        .doc-sheet-table th { background: #f1f5f9; text-transform: uppercase; font-size: 8pt; letter-spacing: .06em; }
        .doc-label { font-weight: bold; }
        .doc-signatures { display: flex; justify-content: space-between; gap: 30px; margin-top: 42px; }
        .doc-signature { width: 45%; text-align: center; font-size: 10pt; }
        .doc-signature .line { border-top: 1px solid #111827; margin-top: 38px; padding-top: 4px; }
        .doc-signature .role { color: #475569; font-size: 8.5pt; }
        .doc-note { font-size: 9.5pt; color: #475569; }
        .doc-footer { margin-top: 28px; border-top: 1px solid #cbd5e1; padding-top: 8px; font-size: 8pt; color: #64748b; text-align: center; }
        @media print {
            body { background: #fff; }
            .print-toolbar { display: none; }
            .print-sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            @page { size: A4 portrait; margin: 16mm; }
            @page landscapePage { size: A4 landscape; margin: 12mm; }
            .print-sheet.landscape { page: landscapePage; }
        }
    </style>
    @stack('head')
</head>
<body>
    <div class="print-toolbar">
        <div class="row">
            <strong style="color:#fff;">@yield('title', 'Printable document')</strong>
            <span style="font-size:12px;color:#94a3b8;">Use your browser's print dialog or download the PDF.</span>
        </div>
        <div class="row">
            @yield('actions')
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print</button>
            <a class="btn btn-outline btn-sm" style="color:#e2e8f0;border-color:#475569;" href="{{ url()->previous() }}">Back</a>
        </div>
    </div>

    @yield('content')
</body>
</html>
