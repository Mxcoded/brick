<?php

namespace Modules\Banquet\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Models\BanquetEnquiry;

class BanquetEnquiryPdfService
{
    public function generate(BanquetEnquiry $enquiry): string
    {
        $reference = $enquiry->reference ?: 'ENQ-'.$enquiry->id;
        $relativePath = 'banquet-enquiries/'.$reference.'.pdf';

        $pdf = Pdf::loadView('banquet::pdf.enquiry', [
            'enquiry' => $enquiry,
            'logoDataUri' => $this->logoDataUri(),
            'settings' => site_settings(),
        ])->setPaper('a4');

        Storage::disk('local')->put($relativePath, $pdf->output());

        return $relativePath;
    }

    public function downloadName(BanquetEnquiry $enquiry): string
    {
        return 'event-enquiry-'.($enquiry->reference ?: $enquiry->id).'.pdf';
    }

    private function logoDataUri(): ?string
    {
        $path = setting('logo');

        if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        try {
            $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';
            $contents = Storage::disk('public')->get($path);

            return 'data:'.$mime.';base64,'.base64_encode($contents);
        } catch (\Throwable) {
            return null;
        }
    }
}
