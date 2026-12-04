<?php

namespace Modules\Banquet\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Models\BanquetEnquiry;
use Modules\Banquet\Services\BanquetEnquiryDocxService;
use Modules\Banquet\Services\BanquetEnquiryDocumentData;
use Modules\Banquet\Services\BanquetEnquiryPdfService;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use ZipArchive;

class BanquetEnquiryDocumentsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        foreach ([
            'hotel_name' => 'Example Boutique Hotel',
            'address' => '1 Example Road, Lagos',
            'phone' => '+234 800 000 0000',
            'email' => 'events@example.com',
            'theme_color' => '#A67C2E',
        ] as $key => $value) {
            Settings::updateOrCreate(
                ['key' => $key, 'domain' => null],
                ['value' => $value, 'type' => 'string']
            );
        }
        flush_site_settings();
    }

    private function enquiry(): BanquetEnquiry
    {
        return BanquetEnquiry::create([
            'reference' => 'EVT-20261203-0001',
            'name' => 'Sample Client',
            'email' => 'client@example.com',
            'phone' => '+234 800 000 0000',
            'preferred_contact_method' => 'WhatsApp',
            'company' => 'Sample Corporate Ltd',
            'event_type' => 'Conference',
            'event_date' => '2027-01-16',
            'event_end_date' => '2027-01-18',
            'guest_count' => 80,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'setup_style' => 'Classroom',
            'preferred_branch' => 'primary',
            'venue_interest' => 'Main event hall',
            'catering_option' => 'Full Catering',
            'catering_details' => 'Tea break and lunch',
            'audio_visual_requirements' => 'Projector, screen and two microphones',
            'parking_required' => true,
            'parking_vehicles' => 20,
            'site_inspection_required' => true,
            'site_inspection_notes' => 'Week of 7 December 2026',
            'hear_about_us' => 'Google',
            'special_requirements' => 'Branded backdrop and quiet room.',
            'status' => 'new',
            'submitted_at' => now('Africa/Lagos'),
            'consent_at' => now('Africa/Lagos'),
            'contact_consent_at' => now('Africa/Lagos'),
        ]);
    }

    #[Test]
    public function shared_document_data_contains_the_reference_sections_and_no_sample_banner(): void
    {
        $document = app(BanquetEnquiryDocumentData::class)->build($this->enquiry());

        $this->assertSame('Event Enquiry', $document['title']);
        $this->assertCount(6, $document['sections']);
        $this->assertSame('1. Contact details', $document['sections'][0]['title']);
        $this->assertSame('Event start date', $document['sections'][1]['rows'][1]['label']);
        $this->assertSame('Event end date', $document['sections'][1]['rows'][2]['label']);
        $this->assertSame('Daily start and end time', $document['sections'][1]['rows'][3]['label']);
        $this->assertSame('6. Internal follow-up (sales team)', $document['sections'][5]['title']);
        $this->assertSame('New', $document['sections'][5]['rows'][0]['value']);
        $this->assertStringNotContainsString('SAMPLE', $document['meta_line']);
        $this->assertStringNotContainsString('SAMPLE', $document['footer']);
    }

    #[Test]
    public function single_day_events_show_the_end_date_as_single_day(): void
    {
        $enquiry = $this->enquiry();
        $enquiry->update(['event_end_date' => $enquiry->event_date]);

        $document = app(BanquetEnquiryDocumentData::class)->build($enquiry->fresh());

        $this->assertStringContainsString('single-day event', $document['sections'][1]['rows'][2]['value']);
    }

    #[Test]
    public function legacy_rows_without_an_end_date_still_generate_documents(): void
    {
        $enquiry = $this->enquiry();
        $enquiry->update(['event_end_date' => null]);

        $document = app(BanquetEnquiryDocumentData::class)->build($enquiry->fresh());
        $this->assertStringContainsString('single-day event', $document['sections'][1]['rows'][2]['value']);

        $pdfPath = app(BanquetEnquiryPdfService::class)->generate($enquiry->fresh());
        $docxPath = app(BanquetEnquiryDocxService::class)->generate($enquiry->fresh());

        Storage::disk('local')->assertExists($pdfPath);
        Storage::disk('local')->assertExists($docxPath);
    }

    #[Test]
    public function pdf_and_editable_word_documents_are_generated_from_the_same_data(): void
    {
        $enquiry = $this->enquiry();

        $pdfPath = app(BanquetEnquiryPdfService::class)->generate($enquiry);
        $docxPath = app(BanquetEnquiryDocxService::class)->generate($enquiry);

        Storage::disk('local')->assertExists($pdfPath);
        Storage::disk('local')->assertExists($docxPath);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($pdfPath));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path($docxPath)) === true);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertIsString($xml);
        $this->assertStringContainsString('1. Contact details', $xml);
        $this->assertStringContainsString('6. Internal follow-up (sales team)', $xml);
        $this->assertStringContainsString('Sample Client', $xml);
        $this->assertStringContainsString('Event start date', $xml);
        $this->assertStringContainsString('Event end date', $xml);
        $this->assertStringContainsString('Saturday, 16 January 2027', $xml);
        $this->assertStringContainsString('Monday, 18 January 2027', $xml);
        $this->assertStringContainsString('☐ Yes', $xml);
        $this->assertStringNotContainsString('SAMPLE', $xml);
        $this->assertStringContainsString('<w:tbl>', $xml);

        $pdfHtml = view('banquet::pdf.enquiry', [
            'document' => app(BanquetEnquiryDocumentData::class)->build($enquiry),
        ])->render();

        $this->assertStringContainsString('Event start date', $pdfHtml);
        $this->assertStringContainsString('Event end date', $pdfHtml);
        $this->assertStringContainsString('Saturday, 16 January 2027', $pdfHtml);
        $this->assertStringContainsString('Monday, 18 January 2027', $pdfHtml);
        $this->assertStringContainsString('09:00 to 17:00 each day', $pdfHtml);
    }
}
