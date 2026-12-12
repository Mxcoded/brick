<?php

namespace Modules\Banquet\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Models\BanquetBeoRevision;

class BanquetBeoPdfService
{
    public function __construct(private BanquetBeoData $data) {}

    public function generate(BanquetBeoRevision $revision): string
    {
        $revision->loadMissing('order');
        $document = $revision->snapshot ?: $this->data->build($revision->order);
        $relativePath = 'banquet-beos/'.$revision->order->order_id.'/revision-'.$revision->revision_no.'.pdf';

        $pdf = Pdf::loadView('banquet::pdf.beo', ['document' => $document])->setPaper('a4');
        Storage::disk('local')->put($relativePath, $pdf->output());

        return $relativePath;
    }

    public function downloadName(BanquetBeoRevision $revision): string
    {
        return 'BEO-'.$revision->order->order_id.'-rev-'.$revision->revision_no.'.pdf';
    }
}
