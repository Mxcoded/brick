<?php

namespace Modules\Banquet\Services;

use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Models\BanquetEnquiry;

class BanquetEnquiryDocumentData
{
    public function build(BanquetEnquiry $enquiry): array
    {
        $hotelName = (string) setting('hotel_name', 'Hotel');
        $submitted = ($enquiry->submitted_at ?? $enquiry->created_at)?->timezone('Africa/Lagos');
        $received = $submitted?->format('j M Y, H:i').' (WAT)';
        $branch = $this->branchLabel($enquiry);
        $venue = $enquiry->venue_interest ?: null;
        $venueAndBranch = trim(implode(': ', array_filter([$branch, $venue], fn ($v) => filled($v))));
        $sourceHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'website';
        $source = $sourceHost.'/meeting-enquiry';

        return [
            'brand' => [
                'name' => $hotelName,
                'address' => (string) setting('address', ''),
                'phone' => (string) setting('phone', ''),
                'email' => (string) setting('email', ''),
                'accent' => (string) setting('theme_color', '#A67C2E'),
                'logo_data_uri' => $this->logoDataUri(),
                'logo_path' => $this->logoPath(),
            ],
            'title' => 'Event Enquiry',
            'meta' => [
                'reference' => (string) ($enquiry->reference ?: 'ENQ-'.$enquiry->id),
                'received' => $received,
                'source' => $source,
            ],
            'meta_line' => 'Reference: '.($enquiry->reference ?: 'ENQ-'.$enquiry->id).'   |   Received: '.$received.'   |   Source: '.$source,
            'sections' => [
                [
                    'title' => '1. Contact details',
                    'rows' => [
                        ['label' => 'Full name', 'value' => $enquiry->name],
                        ['label' => 'Company / organisation', 'value' => $enquiry->company ?: 'Not provided'],
                        ['label' => 'Email', 'value' => $enquiry->email],
                        ['label' => 'Phone / WhatsApp', 'value' => $enquiry->phone],
                        ['label' => 'Preferred contact method', 'value' => $enquiry->preferred_contact_method ?: 'Not specified'],
                    ],
                ],
                [
                    'title' => '2. Event details',
                    'rows' => [
                        ['label' => 'Event type', 'value' => $enquiry->event_type],
                        ['label' => 'Event start date', 'value' => $enquiry->event_date?->format('l, d F Y') ?? 'Not specified'],
                        ['label' => 'Event end date', 'value' => $this->eventEndDateLabel($enquiry)],
                        ['label' => 'Daily start and end time', 'value' => $this->timeRange($enquiry)],
                        ['label' => 'Expected guests', 'value' => (string) $enquiry->guest_count],
                        ['label' => 'Preferred venue / branch', 'value' => $venueAndBranch ?: 'Not specified'],
                        ['label' => 'Room setup style', 'value' => $enquiry->setup_style ?: 'Not specified'],
                    ],
                ],
                [
                    'title' => '3. Requirements',
                    'rows' => [
                        ['label' => 'Catering', 'value' => $this->catering($enquiry)],
                        ['label' => 'Audio-visual', 'value' => $enquiry->audio_visual_requirements ?: 'Not specified'],
                        ['label' => 'Overnight accommodation', 'value' => $this->accommodation($enquiry)],
                        ['label' => 'Parking', 'value' => $this->parking($enquiry)],
                        ['label' => 'Site inspection requested', 'value' => $this->siteInspection($enquiry)],
                        ['label' => 'How they heard about us', 'value' => $enquiry->hear_about_us ?: 'Not specified'],
                    ],
                ],
                [
                    'title' => '4. Special requests',
                    'rows' => [
                        ['label' => 'Notes from the client', 'value' => $enquiry->special_requirements ?: 'Not provided'],
                    ],
                ],
                [
                    'title' => '5. Consent record',
                    'rows' => [
                        ['label' => 'Privacy notice accepted', 'value' => $this->consentLabel($enquiry)],
                        ['label' => 'Agreed to be contacted', 'value' => ($enquiry->contact_consent_at ?? $enquiry->consent_at) ? 'Yes' : 'No'],
                    ],
                ],
                [
                    'title' => '6. Internal follow-up (sales team)',
                    'rows' => [
                        ['label' => 'Status', 'value' => ucfirst(str_replace('_', ' ', (string) $enquiry->status))],
                        ['label' => 'Assigned to', 'value' => $enquiry->assignedTo?->name ?: ''],
                        ['label' => 'Date first contacted', 'value' => $enquiry->first_contacted_at?->format('j M Y') ?: ''],
                        ['label' => 'Site visit date', 'value' => $enquiry->site_visit_at?->format('j M Y') ?: ''],
                        ['label' => 'Quotation sent', 'value' => $enquiry->quotation_sent_at ? 'Yes — '.$enquiry->quotation_sent_at->format('j M Y') : '☐ Yes   ☐ No      Date: ____________'],
                        ['label' => 'Outcome', 'value' => $enquiry->outcome ? ucfirst($enquiry->outcome) : '☐ Confirmed   ☐ Lost   ☐ Pending'],
                        ['label' => 'Notes', 'value' => $enquiry->admin_notes ?: ''],
                    ],
                ],
            ],
            'footer' => 'Generated automatically from the website event enquiry form. Confidential: for '.$hotelName.' sales team use.',
        ];
    }

    private function eventEndDateLabel(BanquetEnquiry $enquiry): string
    {
        $end = $enquiry->event_end_date ?? $enquiry->event_date;

        if (! $end) {
            return 'Not specified';
        }

        $label = $end->format('l, d F Y');

        if ($enquiry->event_date && $enquiry->event_date->isSameDay($end)) {
            $label .= ' (single-day event)';
        }

        return $label;
    }

    private function timeRange(BanquetEnquiry $enquiry): string
    {
        if (! $enquiry->start_time) {
            return 'Not specified';
        }

        $range = $enquiry->end_time ? $enquiry->start_time.' to '.$enquiry->end_time : $enquiry->start_time;
        $multiDay = $enquiry->event_date && $enquiry->event_end_date
            && ! $enquiry->event_end_date->isSameDay($enquiry->event_date);

        return $multiDay ? $range.' each day' : $range;
    }

    private function branchLabel(BanquetEnquiry $enquiry): ?string
    {
        if (! $enquiry->preferred_branch) {
            return null;
        }

        return setting('branch_'.$enquiry->preferred_branch.'_name') ?: ucfirst($enquiry->preferred_branch);
    }

    private function catering(BanquetEnquiry $enquiry): string
    {
        $value = $enquiry->catering_option ?: 'Not specified';

        return $enquiry->catering_details ? $value.' — '.$enquiry->catering_details : $value;
    }

    private function accommodation(BanquetEnquiry $enquiry): string
    {
        if (! $enquiry->accommodation_required) {
            return 'Not required';
        }

        $rooms = $enquiry->rooms_required ? $enquiry->rooms_required.' room(s)' : 'Rooms requested';
        $nights = null;

        if ($enquiry->arrival_date && $enquiry->departure_date) {
            $nights = $enquiry->arrival_date->diffInDays($enquiry->departure_date);
        }

        $value = $rooms;
        if ($nights) {
            $value .= ' for '.$nights.' night(s)';
        }
        if ($enquiry->arrival_date || $enquiry->departure_date) {
            $value .= ' ('.($enquiry->arrival_date?->format('j M Y') ?? '—').' to '.($enquiry->departure_date?->format('j M Y') ?? '—').')';
        }

        return $value;
    }

    private function parking(BanquetEnquiry $enquiry): string
    {
        if (! $enquiry->parking_required) {
            return 'Not required';
        }

        return $enquiry->parking_vehicles ? $enquiry->parking_vehicles.' vehicles' : 'Required';
    }

    private function siteInspection(BanquetEnquiry $enquiry): string
    {
        if (! $enquiry->site_inspection_required) {
            return 'No';
        }

        return $enquiry->site_inspection_notes ? 'Yes: '.$enquiry->site_inspection_notes : 'Yes';
    }

    private function consentLabel(BanquetEnquiry $enquiry): string
    {
        if (! $enquiry->consent_at) {
            return 'No';
        }

        return 'Yes, '.$enquiry->consent_at->timezone('Africa/Lagos')->format('j M Y, H:i').' (WAT)';
    }

    private function logoPath(): ?string
    {
        $path = setting('logo');

        if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->path($path);
    }

    private function logoDataUri(): ?string
    {
        $path = $this->logoPath();

        if (! $path || ! is_file($path)) {
            return null;
        }

        try {
            $mime = mime_content_type($path) ?: 'image/png';

            return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
        } catch (\Throwable) {
            return null;
        }
    }
}
