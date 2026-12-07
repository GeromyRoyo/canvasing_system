<?php

namespace App\Services;

use App\Models\Canvass;
use App\Models\CanvassFile;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

class CanvassPdfService
{
    /**
     * Render the canvass sheet to PDF and store it as a versioned snapshot.
     */
    public function generate(Canvass $canvass, User $generatedBy): CanvassFile
    {
        $canvass->loadMissing(['user', 'item', 'selections.store', 'approver']);

        $version = (int) ($canvass->files()->max('version') ?? 0) + 1;
        $fileName = $canvass->reference_no.'-v'.$version.'.pdf';

        $disk = config('canvass.file_disk', 'local');
        $folder = trim((string) config('canvass.file_folder', 'canvasses'), '/');
        $year = ($canvass->created_at ?? now())->format('Y');
        $path = "{$folder}/{$year}/{$fileName}";

        $html = view('pdf.canvass', [
            'canvass' => $canvass,
            'generatedBy' => $generatedBy,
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

        $output = $dompdf->output();

        Storage::disk($disk)->put($path, $output);

        return $canvass->files()->create([
            'version' => $version,
            'disk' => $disk,
            'path' => $path,
            'original_name' => $fileName,
            'mime_type' => 'application/pdf',
            'size' => strlen($output),
            'generated_at' => now(),
            'generated_by' => $generatedBy->id,
        ]);
    }
}
