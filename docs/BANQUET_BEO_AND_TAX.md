# Banquet BEO and Tax/Service Charge

## Task A — Banquet Event Order

### Data model

- `banquet_beo_revisions` — one row per revision with a JSON snapshot, change summary, generator/time, private PDF/DOCX paths and supersede state.
- `banquet_beo_shares` — department, email, sender/time, acknowledgement token/name/time.
- `banquet_departments` — code, name, email(s), default instruction lines, sort order and active flag.
- `banquet_orders` — added TIN, guarantee-letter flag, guest account, Wi-Fi password, AV requirements, parking arrangement and billing instructions.

### Settings

- `banquet_beo_form_code` (default `6-BP-SM03`)
- `banquet_operation_head_name`
- `banquet_operation_head_phone`
- `banquet_beo_footer_note`
- `branch_primary_contact_name`
- `branch_primary_contact_phone`
- `branch_primary_email`

Department emails and default instruction templates are edited at **Banquet → BEO Departments**.

### Generation

- Event screen → **Generate BEO**.
- The form shows the event summary, editable agenda, per-department instruction lines, finance fields and distribution checkboxes.
- Kitchen, IT, Housekeeping, Engineering, Finance and Security are auto-filled from the event where data exists.
- A new revision is created only when the content changes; unchanged regeneration reuses the revision and refreshes the files.
- Previous revisions are marked `superseded`.
- PDF and Word are generated from the same `BanquetBeoData` structure and stored on the private `local` disk under `banquet-beos/{order_id}/`.
- The old function-sheet PDF route now generates/downloads the BEO.

### Sharing and acknowledgement

- **Share** on a revision sends one email per configured department address immediately, attaching the PDF and Word. If an immediate send fails, the job is queued for retry.
- Each share has a public acknowledgement link. The department can download both files, view the BEO and record their name/time.
- Acknowledging a share notifies the configured **Banquet manager email** (settings) immediately, falling back to the Event enquiry recipient, legacy enquiry recipient, then the main hotel email. If the immediate notification fails, it is queued for retry.
- The revision history shows an **Acknowledgement** column with the revision-level status (not shared, pending, partially acknowledged, fully acknowledged) and each recipient's acknowledgement status, name and time. A revision is **Fully acknowledged** only when every share record for that revision has acknowledged.
- Sharing updates the distribution list and regenerates the files so the ticked departments match those actually sent.

### Menu array fix

- Removed controller-level `json_encode` before the `AsStringArray` cast.
- The cast now unwraps legacy double-encoded values such as `"[\\"corkage\\"]"`.
- BEO PDF/Word output uses `implode(', ', $item->menu_items)` and no longer prints raw JSON.

## Task B — VAT and service charge

### Settings

- `vat_rate` default `7.5`
- `vat_enabled` default on
- `service_charge_enabled_default` default off
- `service_charge_rate` default `10`
- `service_charge_taxable` default on
- `prices_include_tax` default off (tax-exclusive)
- `banquet_pricing_recalculation_permission` default `banquet.pricing.recalculate`

### Event columns

`service_charge_enabled`, `service_charge_rate`, `service_charge_taxable`, `vat_rate`, `prices_include_tax`, `subtotal`, `discount_amount`, `discount_reason`, `service_charge_amount`, `vat_amount`, `grand_total`, `taxable_subtotal`, `hall_rental_vat_applicable`, `pricing_version`, `tax_calculated_at`, `recalculated_at`, `recalculated_by`.

Menu items have `vat_applicable`.

### Calculation order

1. Round each line total to 2 decimals.
2. Subtotal = sum of rounded line totals (net when tax-inclusive).
3. Apply discount (pro-rata across taxable/exempt lines).
4. Service charge = rate × net subtotal after discount, if enabled.
5. VAT = rate × taxable net after discount + taxable service charge.
6. Grand total = net after discount + service charge + VAT.

For tax-inclusive prices, VAT is extracted from the gross line amounts rather than added on top. Discounts reduce the VAT base proportionally.

### Backwards compatibility

- Existing events keep `total_revenue`, payments and invoices unchanged.
- New pricing columns remain null/zero for old events.
- Old events continue using the old additive menu/hall total logic until an authorised user runs **Recalculate Pricing** on the event.
- Recalculation requires a reason, a permission (`banquet.pricing.recalculate`) and creates `banquet_pricing_recalculations` with old/new values and user/time.
- For recalculated events, `total_revenue` becomes the grand total so balance and payment logic continue to work; `subtotal` stores the pre-tax subtotal.

### Display

Breakdown appears on:

- event screen
- invoice PDF
- quotation PDF (new)
- payment modal/screen
- BEO Finance section

## Calculation test matrix

| Scenario | Subtotal | Discount | Service | VAT | Grand |
|---|---:|---:|---:|---:|---:|
| Service off, VAT on, exclusive | 1,000.00 | 0 | 0 | 75.00 | 1,075.00 |
| Service on 10%, VAT on, exclusive | 1,000.00 | 0 | 100.00 | 82.50 | 1,182.50 |
| Service on 10%, service non-VATable | 1,000.00 | 0 | 100.00 | 75.00 | 1,175.00 |
| Exempt line (500 exempt) | 1,500.00 | 0 | 0 | 75.00 | 1,575.00 |
| 100 discount, VAT on | 1,000.00 | 100.00 | 0 | 67.50 | 967.50 |
| Tax-inclusive 1,075 | 1,000.00 | 0 | 0 | 75.00 | 1,075.00 |
| Tax-inclusive + 10% service | 1,000.00 | 0 | 100.00 | 82.50 | 1,182.50 |
| Rounding 3 × 10.01 | 30.03 | 0 | 0 | 2.25 | 32.28 |
| VAT disabled | 1,000.00 | 0 | 100.00 | 0 | 1,100.00 |

Automated in `Modules/Banquet/tests/Feature/BanquetPricingTest.php`.

## Manual checklist

### BEO

1. Open an event → **Generate BEO**.
2. Confirm top table values, agenda, department instructions and distribution.
3. Generate and download PDF and Word.
4. Confirm the menu shows item names, not `["..."]`.
5. Regenerate without changes — revision number should not increase.
6. Change the agenda — revision should increase and the earlier revision should be superseded.
7. Set department emails at **BEO Departments**.
8. Share a revision to one or more departments; confirm the email arrives immediately, share log is created and distribution is ticked.
9. Open the acknowledgement link, download both files, record a name and confirm the acknowledgement time.
10. Compare the sample files in `docs/samples/`.

### VAT / service charge

1. Create a new event; confirm service charge default is off and VAT is 7.5%.
2. Enable service charge and set 10%; confirm subtotal, service, VAT and grand total.
3. Mark one menu line VAT-exempt; confirm VAT excludes it.
4. Add a discount; confirm VAT reduces proportionally.
5. Toggle prices-include-tax and confirm the totals reconcile.
6. Open the invoice, quotation, payment screen and BEO Finance section; confirm the same breakdown.
7. Open an old event; confirm totals are unchanged.
8. Recalculate an old event with a reason; confirm the audit record and new breakdown.
9. Confirm a user without `banquet.pricing.recalculate` cannot recalculate.

## Production deploy notes

```bash
php artisan down --retry=60

php artisan config:clear
php artisan optimize:clear

php artisan module:migrate Banquet --force
php artisan db:seed --class=BanquetDepartmentSeeder --force
php artisan db:seed --class=RoleSeeder --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart

php artisan up
```

Settings to fill in:

- BEO form code
- Operation head name and phone
- Primary branch contact name, phone and email
- BEO footer note
- VAT rate (7.5), VAT enabled
- Service charge default/rate (10) and VATable flag
- Prices include tax
- Department emails and instruction templates

Permissions:

- `banquet.beo.generate`
- `banquet.beo.share`
- `banquet.pricing.recalculate`

Ensure the queue worker is running for retries, scheduled jobs and other queued features. BEO share sends immediately; only failed sends fall back to the queue.

## Samples

- `docs/samples/6-BP-SM03-Event_order-D.docx` — supplied template.
- `docs/samples/function-sheet-0170-2026-current.pdf` — old function sheet for comparison.
- `docs/samples/BEO-0001-2026.pdf` / `.docx` — seeded test event.
- `docs/samples/BEO-0170-2026.pdf` / `.docx` — reconstructed 0170-2026 event.
- `docs/samples/function-sheet-0170-2026-updated.pdf` — updated BEO output for 0170-2026.

## Tax review flags — not implemented

Finance should review:

- FIRS/NRS electronic invoicing and fiscal-system integration.
- Invoice reference/QR and real-time reporting requirements.
- Credit-note/refund reporting.
- Customer TIN validation and filing exports.
- VAT treatment of hall rental, food, beverages, service charge and exempt items.
- State/local hotel, tourism, consumption and LG levies.
- Whether service charge applies to hall rental or only F&B.

## Unfinished / decisions

- The available production SQL backups are dated 1 Dec 2026 and do not contain `0170-2026` (created 7 Dec). The development event was reconstructed from the supplied PDF. Import a current production backup if exact payment/history data is required.
- Service charge is currently calculated on the net subtotal after discount, including hall rental. Finance can confirm whether it should apply to F&B only.
- Discount allocation is pro-rata across taxable and exempt lines.
- Department acknowledgement is implemented through a token link; it does not require staff login.
