<?php

namespace App\Services\Procurement;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class ReportPdfService
{
    /**
     * @param  array<string, mixed>  $report
     */
    public function stream(array $report, string $filename): Response
    {
        $html = view('pdf.report-table', [
            'report' => $report,
            'generatedAt' => now(),
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'.pdf"',
        ]);
    }
}
