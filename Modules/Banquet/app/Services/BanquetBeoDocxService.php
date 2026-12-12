<?php

namespace Modules\Banquet\Services;

use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Models\BanquetBeoRevision;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

class BanquetBeoDocxService
{
    public function __construct(private BanquetBeoData $data) {}

    public function generate(BanquetBeoRevision $revision): string
    {
        $revision->loadMissing('order');
        $document = $revision->snapshot ?: $this->data->build($revision->order);
        $relativePath = 'banquet-beos/'.$revision->order->order_id.'/revision-'.$revision->revision_no.'.docx';
        $accent = ltrim((string) ($document['brand']['accent'] ?? '#A67C2E'), '#');

        $phpWord = new PhpWord;
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 800,
            'marginBottom' => 1000,
            'marginLeft' => 820,
            'marginRight' => 820,
        ]);

        $header = $section->addHeader();
        if (! empty($document['brand']['logo_path'])) {
            $header->addImage($document['brand']['logo_path'], ['height' => 36, 'width' => 115]);
        }
        $header->addText($document['brand']['name'], ['name' => 'Arial', 'size' => 11, 'bold' => true, 'color' => $accent]);
        $header->addText('Primary Contact: '.($document['brand']['primary_contact'] ?: '—'), ['name' => 'Arial', 'size' => 8, 'color' => '555555']);

        $section->addText($document['title'], ['name' => 'Arial', 'size' => 20, 'bold' => true], ['alignment' => 'center', 'spaceAfter' => 120]);
        $section->addText('Form '.$document['form_code'], ['name' => 'Arial', 'size' => 8, 'color' => '666666'], ['alignment' => 'right']);

        $this->topTable($section, $document['top']);
        $section->addText('EVENT DETAILS', ['name' => 'Arial', 'size' => 10, 'bold' => true, 'color' => $accent], ['spaceBefore' => 160, 'spaceAfter' => 60]);
        foreach ($document['agenda'] as $line) {
            $section->addText('• '.$line, ['name' => 'Arial', 'size' => 8.5], ['spaceAfter' => 20]);
        }

        $section->addText('REQUEST & NOTE TO DEPARTMENTS', ['name' => 'Arial', 'size' => 10, 'bold' => true, 'color' => $accent], ['spaceBefore' => 180, 'spaceAfter' => 60]);

        foreach ($document['departments'] as $department) {
            $section->addText($department['name'], ['name' => 'Arial', 'size' => 9, 'bold' => true], ['spaceBefore' => 100, 'spaceAfter' => 30]);
            $section->addText('PLEASE,', ['name' => 'Arial', 'size' => 8, 'bold' => true]);
            if (count($department['instructions'])) {
                foreach ($department['instructions'] as $instruction) {
                    $section->addText('• '.$instruction, ['name' => 'Arial', 'size' => 8], ['spaceAfter' => 10]);
                }
            } else {
                $section->addText('No instructions.', ['name' => 'Arial', 'size' => 8, 'color' => '777777']);
            }

            $signature = $section->addTable(['borderSize' => 0, 'cellMargin' => 20]);
            $signature->addRow();
            $signature->addCell(4500)->addText('NAME: ______________________________', ['name' => 'Arial', 'size' => 8]);
            $signature->addCell(4500)->addText('SIGNATURE: __________________________', ['name' => 'Arial', 'size' => 8]);
        }

        $section->addText('FINANCE', ['name' => 'Arial', 'size' => 10, 'bold' => true, 'color' => $accent], ['spaceBefore' => 180, 'spaceAfter' => 60]);
        $finance = $document['finance'];
        $this->keyValueTable($section, [
            'Billing instructions' => $finance['billing_instructions'],
            'Guest account' => $finance['guest_account'],
            'Deposit status' => $finance['deposit_status'].' - Balance due NGN'.number_format($finance['balance_due'], 2),
            'Guarantee letter attached' => $finance['guarantee_letter_attached'] ? 'Yes' : 'No',
            'TIN Number' => $finance['tin_number'] ?: 'N/A',
            'Price summary' => $finance['price_summary'],
        ]);

        $section->addText('DISTRIBUTION TO', ['name' => 'Arial', 'size' => 10, 'bold' => true, 'color' => $accent], ['spaceBefore' => 180, 'spaceAfter' => 60]);
        $distribution = $section->addTable(['borderSize' => 0, 'cellMargin' => 20]);
        $rows = array_chunk($document['distribution_departments'], 3, true);
        foreach ($rows as $row) {
            $distribution->addRow();
            foreach ($row as $department) {
                $checked = in_array($department['code'], $document['distribution'], true) ? '[X]' : '[ ]';
                $distribution->addCell(3000)->addText($checked.' '.$department['name'], ['name' => 'Arial', 'size' => 8]);
            }
        }

        $footer = $section->addFooter();
        $footer->addText(
            'Operation Head: '.($document['footer']['operation_head'] ?: '—')
            .($document['footer']['operation_head_phone'] ? ' (Tel: '.$document['footer']['operation_head_phone'].')' : '')
            .($document['footer']['note'] ? ' · '.$document['footer']['note'] : ''),
            ['name' => 'Arial', 'size' => 7.5, 'color' => '555555'],
            ['alignment' => 'center']
        );

        $tempPath = tempnam(sys_get_temp_dir(), 'banquet-beo-');
        IOFactory::createWriter($phpWord, 'Word2007')->save($tempPath);
        Storage::disk('local')->put($relativePath, file_get_contents($tempPath));
        @unlink($tempPath);

        return $relativePath;
    }

    public function downloadName(BanquetBeoRevision $revision): string
    {
        return 'BEO-'.$revision->order->order_id.'-rev-'.$revision->revision_no.'.docx';
    }

    private function topTable($section, array $top): void
    {
        $table = $section->addTable([
            'borderSize' => 4,
            'borderColor' => 'BBBBBB',
            'cellMargin' => 50,
            'width' => 100,
            'unit' => 'pct',
        ]);

        $rows = [
            ['Booker / Contact Name', $top['booker_contact'], 'PAX', (string) $top['pax']],
            ['Company Name', $top['company'], 'BEO Distribution Revise No.', (string) $top['revision_no']],
            ['Event Day / Date', $top['event_day_date'], 'Venue Room(s)', $top['venue_rooms'] ?: '—'],
            ['Event Time', $top['event_time'] ?: '—', 'Function Type / Table Arrangement', trim($top['function_type'].' / '.$top['table_arrangement'], ' /')],
            ['Order ID', $top['order_id'], 'Event Status', $top['status']],
        ];

        foreach ($rows as $row) {
            $table->addRow();
            $label = ['bgColor' => 'EFEFEF'];
            $table->addCell(2600, $label)->addText($row[0], ['name' => 'Arial', 'size' => 7.5, 'bold' => true]);
            $table->addCell(3000)->addText((string) $row[1], ['name' => 'Arial', 'size' => 8]);
            $table->addCell(2600, $label)->addText($row[2], ['name' => 'Arial', 'size' => 7.5, 'bold' => true]);
            $table->addCell(3000)->addText((string) $row[3], ['name' => 'Arial', 'size' => 8]);
        }
    }

    private function keyValueTable($section, array $rows): void
    {
        $table = $section->addTable([
            'borderSize' => 4,
            'borderColor' => 'BBBBBB',
            'cellMargin' => 50,
            'width' => 100,
            'unit' => 'pct',
        ]);

        foreach ($rows as $label => $value) {
            $table->addRow();
            $table->addCell(2800, ['bgColor' => 'EFEFEF'])->addText($label, ['name' => 'Arial', 'size' => 7.5, 'bold' => true]);
            $table->addCell(8400)->addText((string) $value, ['name' => 'Arial', 'size' => 8]);
        }
    }
}
