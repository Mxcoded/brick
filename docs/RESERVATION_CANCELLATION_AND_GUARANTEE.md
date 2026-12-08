# Reservation Cancellation, Guarantee and ID Retention

## Policy model

### Cancellation types

- `standard` — free cancellation until the configured cut-off; late cancellation and no-show charge the first night's room rate.
- `non_refundable` — the prepaid amount is retained regardless of the cut-off.
- `corporate` / `promotional` — the rate's custom terms apply. A custom charge rule can be set on the rate code.

Rate codes carry cancellation terms. The terms are copied to the booking at creation and to the registration at check-in so later rate-code changes do not rewrite history.

### Cut-off settings

- `check_in_time` — default `15:00`, `Africa/Lagos`.
- `cancellation_cutoff_mode` — `hours_before_check_in` (default) or `midnight_before_check_in`.
- `cancellation_cutoff_hours` — default `48`.
- `cancellation_standard_terms` — default wording shown at booking and in confirmations.

### Charges

- Free window: no charge.
- Late standard cancellation: first night's room rate.
- Non-refundable: prepaid amount.
- No-show: first night's room rate.
- Early departure: remaining confirmed nights.
- Exceptions: any waived charge requires a written reason and an approver holding `frontdesk.charges.approve`.

### Guarantee

- Public bookings must pay online through Paystack.
- Payment plans: guarantee deposit (default one night) or full amount.
- Deposit rules: `one_night`, `percentage`, `fixed` via `deposit_rule_type` and `deposit_rule_value`.
- Staff-created bookings capture guarantee type: deposit paid, payment link sent, corporate credit, card authorisation, or other with a note.
- Staff can generate a seven-day Paystack payment link from the booking screen.

### Confirmation

Confirmation email, printable page and PDF include:

- cancellation terms
- cut-off date and time in WAT
- deposit paid and balance due
- guarantee type

### ID retention

- Scanned ID copies are stored privately on the `local` disk under `guest-ids/{registration_id}/`.
- `id_retention_days` defaults to `90`.
- `identity:purge-documents --dry-run` lists candidates.
- `identity:purge-documents` deletes only identity document files and marks their database rows deleted. It never deletes bookings, guests or financial records.

## Manual test checklist

### Cancellation

1. Create a booking with check-in more than 48 hours away. Open **Cancel Booking**. Confirm the page shows the free window and ₦0 charge.
2. Create a booking with check-in inside 48 hours. Open **Cancel Booking**. Confirm the page shows the first-night charge and the WAT cut-off.
3. Confirm the cancellation. Check the booking detail shows the cancellation record and the charge.
4. Repeat with a non-refundable rate. Confirm the prepaid amount is shown and logged.
5. Waive a charge without an approver; confirm it is rejected.
6. Waive with an authorised manager, reason and approver; confirm the exception record is created.

### No-show

1. Create a reserved stay or website booking with check-in yesterday.
2. Open **Night Audit → No-show arrivals**.
3. Try to mark no-show without a contact note; confirm it is rejected.
4. Enter a contact note and mark no-show.
5. Confirm the status is no-show, the room is released, and a first-night charge is posted with reservation details.

### Early departure

1. Check in a guest with a future check-out date.
2. Open **Check Out** and confirm the remaining-nights charge is shown.
3. Confirm checkout with the charge applied. Confirm a separate early-departure charge is posted.
4. Repeat and waive with a note and authorised manager. Confirm no charge is posted and an exception record exists.

### Guarantee / Paystack test mode

1. Set Paystack test keys in the payment gateway admin screen.
2. Book publicly with **Guarantee deposit**. Confirm the Paystack amount is the deposit, not the full stay.
3. Complete the Paystack test payment. Confirm the booking shows `partial`, guarantee confirmed, deposit paid and balance due.
4. Repeat with **Pay full amount**. Confirm the full stay is charged.
5. Create a staff booking with no payment, generate a payment link, open it, and complete the Paystack test payment.

### Confirmation email and PDF

1. Complete a deposit booking.
2. Confirm the email contains the cancellation terms, WAT cut-off, deposit paid and balance due.
3. Download the PDF from the confirmation page and from the email link. Confirm the same terms appear.

### Retention job dry run

```bash
php artisan identity:purge-documents --dry-run
```

Confirm it lists only identity documents whose registration checked out more than 90 days ago. Do not run the live command against production until approved.

## Production deploy notes

```bash
php artisan down --retry=60

php artisan config:clear
php artisan optimize:clear

php artisan migrate --force
php artisan module:migrate Website --force
php artisan module:migrate Frontdeskcrm --force

php artisan db:seed --class=Database\\Seeders\\RoleSeeder --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart

php artisan up
```

### Settings to fill in

Open **Website → Branding & Legal** and set:

- Check-in time (default `15:00`)
- Cancellation cut-off mode (`hours_before_check_in` or `midnight_before_check_in`)
- Free cancellation cut-off hours (default `48`)
- Standard cancellation terms
- Guarantee deposit rule (`one_night`, `percentage`, `fixed`)
- Guarantee deposit value (percentage or fixed amount)
- Identity document retention days (default `90`)

### Scheduler

The retention command is scheduled daily at 02:30 in `bootstrap/app.php`. Ensure cron runs Laravel's scheduler:

```cron
* * * * * cd /var/www/inncore && php artisan schedule:run >> /dev/null 2>&1
```

### Queue

Run `php artisan queue:restart` after deploy so confirmation emails use the new templates.

## Known limitations / decisions

- Paystack payment links are generated from admin bookings (phone/WhatsApp reservations). Walk-in registrations capture the guarantee field and can record payments at the front desk; a separate registration-level Paystack link is not included yet.
- ID number encryption is proposed below but intentionally not applied.
- The retention command must be dry-run and approved before it is run against production.


## ID number encryption proposal (not applied)

Recommended staged approach:

1. Add encrypted casts for `guests.identification_number` and `registrations.identification_number` using Laravel `encrypted` casting and a key from `APP_KEY`/a dedicated key.
2. Add an indexed `identification_last_four` column for search and support without decrypting every row.
3. Backfill in batches: read plaintext, write ciphertext, verify a sample, then drop the plaintext fallback.
4. Introduce reduced storage: `identification_type`, `identification_last_four`, `verified_by`, `verified_at`, and a nullable encrypted full value only where legally required.
5. Update exports and imports to avoid writing plaintext ID numbers to CSV.
6. Keep scanned copies under the retention job; they are separate from the number fields.

Do not apply this until the key-management and legal-retention decisions are approved.
