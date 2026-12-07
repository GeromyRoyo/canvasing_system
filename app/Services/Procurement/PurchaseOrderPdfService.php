<?php

namespace App\Services\Procurement;

use App\Models\PurchaseOrder;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class PurchaseOrderPdfService
{
    public function stream(PurchaseOrder $order): Response
    {
        $order->loadMissing([
            'supplier', 'purchaseRequest.department', 'rfq', 'abstract',
            'items', 'creator',
        ]);

        $html = view('pdf.purchase-order', [
            'order' => $order,
            'generatedAt' => now(),
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$order->number.'.pdf"',
        ]);
    }
}
