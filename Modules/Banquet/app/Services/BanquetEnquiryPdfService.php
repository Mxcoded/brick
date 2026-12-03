<?php

namespace Modules\Banquet\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Models\BanquetEnquiry;

class BanquetEnquiryPdfService
{
    public function __construct(private BanquetEnquiryDocumentData $documentData) {}

    public function generate(BanquetEnquiry $enquiry): string
    {
        $reference = $enquiry->reference ?: 'ENQ-'.$enquiry->id;
        $relativePath = 'banquet-enquiries/'.$reference.'.pdf';

        $pdf = Pdf::loadView('banquet::pdf.enquiry', [
            'document' => $this->documentData->build($enquiry),
        ])->setPaper('a4');

        Storage::disk('local')->put($relativePath, $pdf->output());

        return $relativePath;
    }

    public function downloadName(BanquetEnquiry $enquiry): string
    {
        return 'event-enquiry-'.($enquiry->reference ?: $enquiry->id).'.pdf';
    }
}
