# Identity document storage audit

Status: **proposal only — no existing identity data has been converted.**

## Current storage

Guest identity details are stored as plain text in more than one place:

| Table / model | Columns | Written by |
|---|---|---|
| `guests` (`Modules\Frontdeskcrm\Models\Guest`) | `identification_type`, `identification_number` | Public booking (`WebsiteController::storeBooking()`), front desk |
| `guest_profiles` | `identification_type`, `identification_number` | Guest profile updates |
| `registrations` | `identification_type`, `identification_number` | Front desk check-in and check-in from booking |

The public booking form currently describes the data as “securely stored”, but the database values are not encrypted at rest by the application. Access depends on database permissions, backups, and staff UI permissions.

## Risk

- NIN, passport, driver's licence, and voter's card numbers are sensitive identity data.
- Plain-text values are exposed to database backups, read-only reporting access, and any accidental dump.
- The audit trail may capture plain-text changes when these fields are updated.
- Retention and access rules are not enforced by the schema.

## Proposed migration plan (requires approval)

1. Add nullable parallel columns:
   - `identification_number_encrypted` (`text`, nullable) on `guests`, `guest_profiles`, and `registrations`.
2. Add `encrypted` casts for the new columns only. Do **not** add an encrypted cast to the existing columns, because Laravel would try to decrypt existing plain-text values and fail.
3. Dual-write during a transition period:
   - keep writing the existing plain column for compatibility;
   - write the encrypted column as well.
4. Backfill in chunks with a queued command:
   - read each row;
   - skip empty values;
   - skip values that already decrypt successfully;
   - write the encrypted value;
   - log failures without logging the identity number.
5. Verify row counts and sample reads, then switch reads to the encrypted column.
6. Remove the plain columns in a later, separately approved migration.

## Decisions required before conversion

- Approve the parallel-column migration and dual-write period.
- Confirm retention period and which roles may view identity data.
- Confirm whether database backups are encrypted and for how long they are kept.
- Confirm whether identity numbers should be masked in staff screens and PDFs after verification.
- Confirm the legal basis and notice wording for ID collection in each operating jurisdiction.

Until those decisions are made, this change leaves all existing identity data untouched.
