<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Rfq;
use App\Services\Procurement\ReportPdfService;
use App\Services\Procurement\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    private const LABELS = [
        'purchase-requests' => 'Purchase Request Reports',
        'canvassing' => 'Supplier Canvassing Reports',
        'quotation-comparison' => 'Supplier Quotation Comparison',
        'abstracts' => 'Abstract of Canvass',
        'purchase-orders' => 'Approved Purchase Orders',
        'transaction-history' => 'Procurement Transaction History',
        'budget-utilization' => 'Budget Utilization',
        'supplier-performance' => 'Supplier Performance',
        'audit-trail' => 'Audit Trail Reports',
    ];

    public function __construct(
        private readonly ReportService $reports,
        private readonly ReportPdfService $pdf,
    ) {}

    public function index(): View
    {
        return view('reports.index', ['types' => self::LABELS]);
    }

    public function show(string $type, Request $request): View
    {
        abort_unless(array_key_exists($type, self::LABELS), 404);

        $filters = $request->only(['from', 'to', 'status', 'action', 'rfq_id']);
        $report = $this->reports->build($type, $filters);
        $rfqs = Rfq::query()->orderByDesc('id')->get(['id', 'number']);

        return view('reports.table', [
            'type' => $type,
            'label' => self::LABELS[$type],
            'report' => $report,
            'filters' => $filters,
            'rfqs' => $rfqs,
        ]);
    }

    public function pdf(string $type, Request $request): Response
    {
        abort_unless(array_key_exists($type, self::LABELS), 404);

        $report = $this->reports->build($type, $request->only([
            'from', 'to', 'status', 'action', 'rfq_id',
        ]));

        return $this->pdf->stream($report, $type.'-'.now()->format('Ymd-His'));
    }
}
