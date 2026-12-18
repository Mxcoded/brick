# Maintenance Pending Jobs / Urgency Operations

This document covers the structured maintenance workflow added for the General Group Manager (GGM) Pending Jobs report.

## Urgency levels

Exactly three urgency values are enforced on new/edited maintenance jobs:

| Key | Label | Default definition setting |
|---|---|---|
| `critical` | Critical | `maintenance_urgency_critical_definition` — "Must be dealt with immediately." |
| `urgent` | Urgent | `maintenance_urgency_urgent_definition` — "Needs a timeline (expected completion date)." |
| `normal` | Normal | `maintenance_urgency_normal_definition` — "To be prioritised." |

Rules:

- **Critical**
  - Must have an assignee. Saving a Critical job without `assigned_to` fails validation.
  - Sending a Critical job (created or escalated) immediately emails and writes an in-app database notification for the configured **Maintenance head** (`maintenance_head_email`) and **General Manager** (`maintenance_gm_email`). If those are blank, `MAINTENANCE_RECIPIENTS` is used as an email fallback. In-app notifications target active users whose email matches a configured recipient.
  - A Critical job that affects room availability can be linked to a room/unit. The maintenance job page shows a warning and the Front Desk housekeeping dashboard lists the room with a warning and a **Mark out of order** action. Reservations are never changed automatically.
- **Urgent**
  - Must have an expected completion date before it can be saved or moved on (status changes also fail without a date).
- **Normal**
  - May have no expected completion date. Jobs with no date appear in the **To prioritise** list on the Pending Jobs report and can be given a date by editing the job.
  - Moving a Normal job from no date to an expected date is logged as a `prioritised` event (who, when, old/new date, reason if supplied).

All urgency changes are logged in `maintenance_log_events` with `urgency_changed`, actor, from, to and reason. Editing urgency from an existing value requires `maintenance.urgency.set` and a non-empty reason.

Legacy/imported jobs without an urgency are flagged `urgency_to_set = true` and display as **Urgency to be set** until triaged.

## Structured statuses and progress notes

Statuses are fixed keys separate from free-text notes:

- New
- Awaiting quotation
- Awaiting approval
- Approved
- In progress
- On hold (materials or vendor)
- On hold (management decision)
- Completed
- Cancelled

Entering **Awaiting quotation** sets `awaiting_quotation_since`; entering **Awaiting approval** sets `awaiting_approval_since`. Leaving either status clears its waiting timestamp. The pending report shows days awaiting quotation/approval and summary counts.

Progress notes are stored in `maintenance_log_notes` with author and timestamp. They are separate from the job/complaint description.

## Locations

- Location master: `maintenance_locations`, scoped by branch key (`primary` / `secondary`, labels from `branch_primary_name` / `branch_secondary_name` settings).
- Seeded defaults for the primary branch: `AP1`–`AP19`, `T1`, `Penthouse`, Lobby entrance, Generator house, Laundry, Swimming pool, Building exterior.
- Manage locations in the UI at **Maintenance → Locations** (add/edit/soft delete/active toggle).
- A job can have multiple locations in `maintenance_log_locations`, each with its own status, note and completed date. Multi-location jobs display **x of y locations done** plus remaining locations in the report.

## Dates, costs, vendors, attachments

Job fields include:

- Reported date/time (`complaint_datetime`), expected completion date, completed date
- Vendor, quotation reference
- Estimated, quoted, approved and actual cost (NGN)
- Affects room availability flag + optional room/unit link
- Source/import metadata (`import_source`, `import_row`)

**Cost implication** = approved cost if present, otherwise quoted cost, otherwise estimated cost. If none are present, actual cost is used as a fallback. The report shows the amount plus the basis label (Approved/Quoted/Estimated/Actual).

Attachments are stored privately on the `local` disk under `maintenance/{job_id}/attachments` in `maintenance_log_attachments` with type `before`, `after`, `document` or `quotation`. Supported uploads: jpg/jpeg/png/webp/pdf/doc/docx/xls/xlsx.

## Pending Jobs report

URL: `/maintenance/pending-jobs`

Default view:

- Excludes Completed and Cancelled jobs.
- Orders Critical first, then Urgent by expected completion date, then Normal, then Urgency to be set.
- Grouped under urgency headings with colour coding plus text labels (readable in black-and-white print).
- Columns: S/N, Pending maintenance job, Location, Level of urgency, Status, Expected date of completion, Cost implication (₦), Vendor, Days waiting.

Filters:

- Branch
- Urgency (including Urgency to be set)
- Status
- Location
- Vendor
- Reported date from/to
- Include completed in the last N days
- Overdue only

Summary: total pending, counts per urgency, overdue count, awaiting quotation/approval counts, cost implication by urgency, total cost implication.

Exports:

- **PDF** — A4 landscape with hotel name, branch, report date/time (Africa/Lagos), generated by, filters used, summary and grouped urgency tables.
- **Excel** — `.xlsx` with metadata, summary, frozen header row (`A9`), auto-filter over the jobs table, urgency row shading and naira number formatting on the cost column (`"₦"#,##0.00`).
- **Share** — emails PDF + Excel attachments to `maintenance_report_recipients` (fallback: Maintenance head + GM emails, then `MAINTENANCE_RECIPIENTS`), records each attempt in `maintenance_report_sends`, and stores generated files under `maintenance/reports/`.

Scheduled share:

- Settings: `maintenance_report_schedule_enabled`, `maintenance_report_schedule_day` (default `monday`), `maintenance_report_schedule_time` (default `08:00`, Africa/Lagos).
- Command: `php artisan maintenance:share-pending-jobs --scheduled`
- Registered on the Laravel scheduler every minute with `withoutOverlapping(60)` and self-gates to the configured day/time; it sends at most one scheduled report per day.

## Importing the GGM sample

Command:

```bash
# Dry run (default, no database changes)
php artisan maintenance:import-pending-jobs

# Import into a branch (default primary)
php artisan maintenance:import-pending-jobs --apply
php artisan maintenance:import-pending-jobs --file="docs/samples/Pending_Job_GGm.xlsx" --branch=primary --apply
```

Behavior:

- Reads the workbook columns `S/N | Pending maintenance job | Location | Level of urgency | Status | Expected date of completion | Cost implication (₦)`.
- Status mapping:
  - `Done` / `Completed` → Completed
  - `In progress` → In progress
  - `Awaiting new quotation from the vendor` → Awaiting quotation
  - `Awaiting approval` → Awaiting approval
  - `To be advised by the management` → On hold (management decision)
  - blank → New
- Keeps the original status text as a progress note (with author blank / imported).
- Splits multi-location cells into per-location `maintenance_log_locations` rows. For mould/mold jobs, AP1/AP2/AP18/AP10 are marked Completed and the remaining locations In progress.
- Leaves `urgency` empty and sets `urgency_to_set = true` on every imported job.
- Creates/finds location master rows for the selected branch.
- Idempotent via `import_source` + `import_row`; re-running skips already imported rows.
- Never runs against production automatically.

**Outstanding input:** `docs/samples/Pending_Job_GGm.xlsx` was not present in the workspace at implementation time. The command and tests are ready; add the workbook and run the dry-run first, then `--apply`.

## Urgency / status dashboard

The Maintenance dashboard shows pending tiles for Critical, Urgent and Normal, plus an overdue pending tile highlighted when overdue jobs exist. The legacy priority field is kept for backwards compatibility only; new jobs use urgency.

## Permissions added

- `maintenance.jobs.create`
- `maintenance.jobs.update`
- `maintenance.urgency.set`
- `maintenance.reports.view`
- `maintenance.reports.share`

Existing legacy permissions still allow the old routes for backwards compatibility. `RoleSeeder` grants the new permissions to `admin` (all) and the maintenance-related ones to `maintenance_engineer` except report sharing.

## Manual test checklist

1. Run migrations and seeders on a non-production environment.
2. Open **Maintenance → Locations**; add and edit a location, toggle active.
3. Create a **Critical** job without an assignee → blocked; assign a user → saved.
4. Confirm Critical notification email arrives immediately and the configured manager/GM users see a new database notification.
5. Add a room/unit and enable **Affects room availability** on a Critical job; open Front Desk → Housekeeping → warning + **Mark out of order** action shown; verify no reservation changed automatically.
6. Create an **Urgent** job without an expected date → blocked; add date → saved; try moving status without date on an invalid legacy urgent row → blocked.
7. Create a **Normal** job without date → appears in **To prioritise**; set expected date → audit trail shows `prioritised` event.
8. Change urgency on an existing job without reason → blocked; with `maintenance.urgency.set` permission and reason → saved and event logged with actor/from/to/reason.
9. Move job through Awaiting quotation → Awaiting approval → Approved; verify waiting timestamps/days and summary counts.
10. Create a multi-location job (e.g. 11 locations); mark 4 completed → shows `4 of 11 locations done` and remaining list.
11. Add progress notes and upload before/after/document/quotation files; download and delete.
12. Test cost implication preference: set estimated, quoted, approved; verify Approved label/amount; clear approved → Quoted; clear quoted → Estimated.
13. Open **Pending Jobs**; test every filter (branch, urgency, status, location, vendor, date range, include completed N days, overdue only).
14. Verify ordering Critical → Urgent (date ascending) → Normal; verify overdue count and days overdue.
15. Export PDF (A4 landscape) and Excel; verify metadata, frozen header, auto-filter, naira formatting and cost basis.
16. Configure report recipients; use **Share Report**; verify inbox PDF + Excel and `maintenance_report_sends` record.
17. Enable scheduled report for a test day/time; confirm command/scheduler sends once and records the send.
18. Run `maintenance:import-pending-jobs` (dry run), add the real workbook, review output, then `--apply`; verify 18 jobs, 11-location mould split, original status notes, empty urgency + “urgency to be set”; re-run apply and verify no duplicates.
19. Set urgencies on imported jobs, then export the comparison sample PDF/Excel.
20. Check dashboard Critical/Urgent/Normal and overdue highlight.

## Production deployment notes

1. Pull code, ensure dependencies already include maatwebsite/excel and dompdf.
2. Clear caches:
   ```bash
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   ```
3. Run module migrations (after backup, non-production first):
   ```bash
   php artisan migrate --force
   ```
   (If using modular migration commands, ensure `Modules/Maintenance/database/migrations` are included.)
   New tables intentionally avoid DB foreign keys to legacy `maintenance_logs` and `users` because some deployed databases have incompatible legacy primary-key types/engines. Indexed `unsignedBigInteger` columns are used and `MaintenanceLog::booted()` cleans up child rows on delete. The 000002/000003 migrations are guarded with `Schema::hasTable()` and repair missing indexes so if a MySQL partial migration failure left `maintenance_locations`, `maintenance_log_notes` or another table behind, re-running `php artisan migrate --force` safely resumes without dropping data.
4. Seed permissions and location master:
   ```bash
   php artisan db:seed --class=RoleSeeder --force
   php artisan db:seed --class=MaintenanceLocationSeeder --force
   ```
5. Fill settings in Admin → Branding & Legal:
   - Maintenance Critical/Urgent/Normal definitions
   - Maintenance head email
   - General Manager email (maintenance)
   - Pending Jobs report recipients
   - Scheduled report enabled/day/time
6. Ensure Laravel scheduler cron is running:
   ```cron
   * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
   ```
7. Restart queue worker if running (existing legacy maintenance notifications are queued; new Critical notifications and report shares send immediately):
   ```bash
   php artisan queue:restart
   ```
8. Confirm `storage/app/private/maintenance` is writable for attachments and report files.
9. Run dry-run import on the target environment and only then `--apply` if approved.
10. Rebuild route/view caches if production uses cached routes/views.

## Known limitations / decisions still needed

- `docs/samples/Pending_Job_GGm.xlsx` was missing, so the actual 18-job import and the comparison sample report from imported data could not be generated/verified yet. The importer currently handles status mapping and the described mould split; once the real workbook is available, verify column/location wording (e.g. separators or notes embedded in location cells) and adjust parser if needed.
- Legacy `priority` remains in the database/UI only as a compatibility field; urgency is the operational field. Existing legacy logs are flagged `urgency_to_set`.
- Front Desk supports housekeeping status **out_of_service** (used for the “Mark out of order” action); its room-unit enum does not currently include a separate persistent `out_of_order` value, so the action uses the supported housekeeping status and does not alter reservations.
- Scheduled report currently sends the default unfiltered Pending Jobs report; per-schedule filters were not requested.
