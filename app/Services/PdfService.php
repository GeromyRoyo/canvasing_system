<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class PdfService
{
    public function download(string $view, array $data, string $filename, string $paper = 'A4', string $orientation = 'portrait'): Response
    {
        return $this->render($view, $data, $filename, $paper, $orientation, true);
    }

    public function stream(string $view, array $data, string $filename, string $paper = 'A4', string $orientation = 'portrait'): Response
    {
        return $this->render($view, $data, $filename, $paper, $orientation, false);
    }

    private function render(string $view, array $data, string $filename, string $paper, string $orientation, bool $attachment): Response
    {
        $options = new Options;
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('chroot', base_path());

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        $disposition = $attachment ? 'attachment' : 'inline';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
        ]);
    }
}
