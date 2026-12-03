<?php

namespace Modules\Banquet\Services;

use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Models\BanquetEnquiry;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

class BanquetEnquiryDocxService
{
    public function __construct(private BanquetEnquiryDocumentData $documentData) {}

    public function generate(BanquetEnquiry $enquiry): string
    {
        $document = $this->documentData->build($enquiry);
        $reference = $enquiry->reference ?: 'ENQ-'.$enquiry->id;
        $relativePath = 'banquet-enquiries/'.$reference.'.docx';
        $accent = ltrim($document['brand']['accent'], '#');

        $phpWord = new PhpWord;
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 850,
            'marginBottom' => 1000,
            'marginLeft' => 960,
            'marginRight' => 960,
        ]);

        $header = $section->addHeader();
        if ($document['brand']['logo_path']) {
            $header->addImage($document['brand']['logo_path'], ['height' => 38, 'width' => 120]);
        }
        $header->addText($document['brand']['name'], [
            'name' => 'Arial',
            'size' => 12,
            'bold' => true,
            'color' => $accent,
        ]);

        $section->addText($document['title'], [
            'name' => 'Arial',
            'size' => 26,
            'bold' => true,
            'color' => '1F1F1F',
        ], ['spaceAfter' => 80]);
        $section->addText($document['meta_line'], [
            'name' => 'Arial',
            'size' => 9.5,
            'color' => '555555',
        ], ['spaceAfter' => 160]);

        foreach ($document['sections'] as $sectionData) {
            $section->addText($sectionData['title'], [
                'name' => 'Arial',
                'size' => 12,
                'bold' => true,
                'color' => $accent,
            ], [
                'borderBottomColor' => $accent,
                'borderBottomSize' => 8,
                'borderBottomSpace' => 2,
                'spaceBefore' => 180,
                'spaceAfter' => 80,
            ]);

            $table = $section->addTable([
                'borderSize' => 4,
                'borderColor' => 'D9D4C7',
                'cellMargin' => 80,
                'width' => 100,
                'unit' => 'pct',
            ]);

            foreach ($sectionData['rows'] as $row) {
                $table->addRow();
                $labelCell = $table->addCell(3000, [
                    'bgColor' => 'F2F0EB',
                    'borderSize' => 4,
                    'borderColor' => 'D9D4C7',
                ]);
                $labelCell->addText($row['label'], [
                    'name' => 'Arial',
                    'size' => 10.5,
                    'bold' => true,
                    'color' => '1F1F1F',
                ]);

                $valueCell = $table->addCell(6906, [
                    'borderSize' => 4,
                    'borderColor' => 'D9D4C7',
                ]);
                $valueCell->addText($row['value'] !== '' ? $row['value'] : ' ', [
                    'name' => 'Arial',
                    'size' => 10.5,
                    'color' => '1F1F1F',
                ]);
            }
        }

        $footer = $section->addFooter();
        $footer->addText($document['footer'], [
            'name' => 'Arial',
            'size' => 8,
            'color' => '777777',
        ], ['alignment' => 'center']);

        $tempPath = tempnam(sys_get_temp_dir(), 'event-enquiry-');
        IOFactory::createWriter($phpWord, 'Word2007')->save($tempPath);
        Storage::disk('local')->put($relativePath, file_get_contents($tempPath));
        @unlink($tempPath);

        return $relativePath;
    }

    public function downloadName(BanquetEnquiry $enquiry): string
    {
        return 'event-enquiry-'.($enquiry->reference ?: $enquiry->id).'.docx';
    }
}
