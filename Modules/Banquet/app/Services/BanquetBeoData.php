<?php

namespace Modules\Banquet\Services;

use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Models\BanquetDepartment;
use Modules\Banquet\Models\BanquetOrder;

class BanquetBeoData
{
    public function build(BanquetOrder $order, array $input = []): array
    {
        $order->loadMissing(['customer', 'eventDays.menuItems', 'eventDays.venue', 'eventDays.style', 'payments']);

        $departments = BanquetDepartment::where('is_active', true)->orderBy('sort_order')->get();
        $blocks = $departments->where('is_block', true)->values();
        $latest = $order->beoRevisions()->first();
        $revisionNo = (int) ($input['revision_no'] ?? (($latest?->revision_no ?? 0) + 1));
        $agenda = $this->agenda($order, $input['agenda'] ?? null);
        $distribution = array_values(array_unique((array) ($input['distribution'] ?? $latest?->snapshot['distribution'] ?? [])));

        $departmentBlocks = [];
        foreach ($blocks as $department) {
            $provided = $input['department_instructions'][$department->code] ?? null;
            if (is_string($provided)) {
                $provided = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $provided) ?: [])));
            }

            $fromLatest = ! is_array($provided)
                && isset($latest?->snapshot['departments'][$department->code]['instructions']);

            $instructions = is_array($provided)
                ? array_values(array_filter(array_map('trim', $provided)))
                : ($latest?->snapshot['departments'][$department->code]['instructions'] ?? null);

            if (! is_array($instructions)) {
                $instructions = $department->default_instructions ?: [];
            }

            if (! $fromLatest && ! is_array($provided)) {
                $instructions = $this->autoFill($order, $department->code, $instructions, $input);
            }

            $departmentBlocks[$department->code] = [
                'code' => $department->code,
                'name' => mb_strtoupper($department->name),
                'email' => $department->email,
                'instructions' => $instructions,
                'name_label' => 'NAME:',
                'signature_label' => 'SIGNATURE:',
            ];
        }

        $branchName = (string) setting('branch_primary_name', '');
        $contactName = (string) (setting('branch_primary_contact_name') ?: setting('gm_name', '') ?: 'Reservations');
        $contactPhone = (string) (setting('branch_primary_contact_phone') ?: setting('phone', ''));
        $primaryContact = $contactName;
        if ($contactPhone !== '') {
            $primaryContact .= ($primaryContact !== '' ? ' · ' : '').$contactPhone;
        }
        $hotelName = (string) setting('hotel_name', 'Hotel');

        return [
            'order_id' => $order->order_id,
            'revision_no' => $revisionNo,
            'title' => 'BANQUET EVENT ORDER',
            'form_code' => (string) setting('banquet_beo_form_code', '6-BP-SM03'),
            'brand' => [
                'name' => $hotelName,
                'branch' => $branchName,
                'primary_contact' => $primaryContact,
                'address' => (string) setting('address', ''),
                'phone' => (string) setting('phone', ''),
                'email' => (string) setting('email', ''),
                'accent' => (string) setting('theme_color', '#A67C2E'),
                'logo_path' => $this->logoPath(),
                'logo_data_uri' => $this->logoDataUri(),
            ],
            'footer' => [
                'operation_head' => (string) setting('banquet_operation_head_name', ''),
                'operation_head_phone' => (string) setting('banquet_operation_head_phone', ''),
                'note' => (string) setting('banquet_beo_footer_note', ''),
            ],
            'top' => [
                'booker_contact' => $order->contact_person_name,
                'pax' => (int) $order->eventDays->sum('guest_count'),
                'company' => $order->customer?->organization ?: 'Individual',
                'revision_no' => $revisionNo,
                'event_day_date' => $this->eventDates($order),
                'venue_rooms' => $order->eventDays->pluck('venue.name')->filter()->unique()->implode(', ')
                    ?: $order->eventDays->pluck('room')->filter()->unique()->implode(', '),
                'event_time' => $this->eventTimes($order),
                'function_type' => $order->eventDays->pluck('event_type')->unique()->implode(', '),
                'table_arrangement' => $order->eventDays->pluck('style.name')->filter()->unique()->implode(', ')
                    ?: $order->eventDays->pluck('setup_style')->filter()->unique()->implode(', '),
                'status' => $order->status,
                'order_id' => $order->order_id,
            ],
            'agenda' => $agenda,
            'departments' => $departmentBlocks,
            'distribution' => $distribution,
            'distribution_departments' => $departments->map(fn ($department) => [
                'code' => $department->code,
                'name' => mb_strtoupper($department->name),
            ])->values()->all(),
            'finance' => $this->finance($order, $input),
            'status' => $order->status,
        ];
    }

    private function agenda(BanquetOrder $order, mixed $provided): array
    {
        if (is_array($provided)) {
            return array_values(array_filter(array_map('trim', $provided)));
        }

        if (is_string($provided) && trim($provided) !== '') {
            return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $provided) ?: [])));
        }

        $lines = [];
        foreach ($order->eventDays->sortBy('event_date') as $day) {
            $meals = $day->menuItems->pluck('meal_type')->map(fn ($meal) => mb_strtolower($meal))->unique()->implode(', ');
            $label = $day->event_date->format('l d');
            $description = $day->event_description ?: $day->event_type;
            $lines[] = trim($label.': '.$description.($meals ? ' — '.$meals : ''));
        }

        return $lines;
    }

    private function autoFill(BanquetOrder $order, string $code, array $instructions, array $input): array
    {
        $venues = $order->eventDays->pluck('venue.name')->filter()->unique()->implode(', ');
        $styles = $order->eventDays->pluck('style.name')->filter()->unique()->implode(', ');
        $pax = (int) $order->eventDays->sum('guest_count');

        return match ($code) {
            'executive_chef' => array_merge($instructions, $this->kitchenLines($order)),
            'kitchen' => array_merge($instructions, $this->kitchenLines($order)),
            'fnb_operation' => array_merge($instructions, [trim("Venue: {$venues}. Setup: {$styles}. PAX: {$pax}.")]),
            'housekeeping' => array_merge($instructions, [trim("Venue: {$venues}. Setup: {$styles}. PAX: {$pax}.")]),
            'engineering' => array_merge($instructions, [trim("Venue: {$venues}. Setup: {$styles}. PAX: {$pax}.")]),
            'it' => array_merge($instructions, array_values(array_filter([
                $order->wifi_password ? 'Internet password: '.$order->wifi_password : null,
                $order->av_requirements ?: null,
            ]))),
            'finance' => array_merge($instructions, array_values(array_filter([
                $order->billing_instructions ?: null,
                'Guest account: '.($order->guest_account_no ?: 'To be created'),
                'Guarantee letter attached: '.($order->guarantee_letter_attached ? 'Yes' : 'No'),
                'TIN Number: '.($order->tin_number ?: 'N/A'),
                'Price summary: '.$this->priceSummary($order, $input),
            ]))),
            'security' => array_merge($instructions, array_values(array_filter([
                $order->parking_arrangement ?: null,
            ]))),
            default => $instructions,
        };
    }

    private function kitchenLines(BanquetOrder $order): array
    {
        $lines = [];
        foreach ($order->eventDays->sortBy('event_date') as $day) {
            foreach ($day->menuItems as $item) {
                $items = implode(', ', $item->menu_items ?? []);
                $lines[] = sprintf(
                    '%s: %s for %s guests%s',
                    $day->event_date->format('D d M'),
                    $item->meal_type,
                    $item->quantity ?: $day->guest_count,
                    $items ? ' — '.$items : ''
                );
            }
        }

        return $lines;
    }

    private function finance(BanquetOrder $order, array $input): array
    {
        $paid = (float) $order->paid_amount;
        $total = (float) ($order->grand_total ?? $order->total_revenue);

        return [
            'billing_instructions' => $order->billing_instructions ?: 'Assist with billing.',
            'guest_account' => $order->guest_account_no ?: 'To be created',
            'deposit_status' => $paid > 0 ? 'Paid ₦'.number_format($paid, 2) : 'No deposit recorded',
            'balance_due' => max(0, $total - $paid),
            'guarantee_letter_attached' => (bool) $order->guarantee_letter_attached,
            'tin_number' => $order->tin_number,
            'subtotal' => (float) ($order->subtotal ?? $order->total_revenue),
            'discount' => (float) ($order->discount_amount ?? 0),
            'service_charge' => (float) ($order->service_charge_amount ?? 0),
            'vat' => (float) ($order->vat_amount ?? 0),
            'grand_total' => $total,
            'price_summary' => $this->priceSummary($order, $input),
        ];
    }

    private function priceSummary(BanquetOrder $order, array $input): string
    {
        $parts = ['Subtotal NGN'.number_format((float) ($order->subtotal ?? $order->total_revenue), 2)];
        if ((float) ($order->discount_amount ?? 0) > 0) {
            $parts[] = 'Discount NGN'.number_format((float) $order->discount_amount, 2);
        }
        if ((float) ($order->service_charge_amount ?? 0) > 0) {
            $parts[] = 'Service charge NGN'.number_format((float) $order->service_charge_amount, 2);
        }
        if ((float) ($order->vat_amount ?? 0) > 0) {
            $parts[] = 'VAT NGN'.number_format((float) $order->vat_amount, 2);
        }
        $parts[] = 'Grand total NGN'.number_format((float) ($order->grand_total ?? $order->total_revenue), 2);

        return implode('; ', $parts);
    }

    private function eventDates(BanquetOrder $order): string
    {
        return $order->eventDays->sortBy('event_date')
            ->map(fn ($day) => $day->event_date->format('D, d M Y'))
            ->unique()
            ->implode(' / ');
    }

    private function eventTimes(BanquetOrder $order): string
    {
        return $order->eventDays->sortBy('event_date')
            ->map(fn ($day) => substr((string) $day->start_time, 0, 5).' - '.substr((string) $day->end_time, 0, 5))
            ->unique()
            ->implode(' / ');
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
            return 'data:'.(mime_content_type($path) ?: 'image/png').';base64,'.base64_encode(file_get_contents($path));
        } catch (\Throwable) {
            return null;
        }
    }
}
