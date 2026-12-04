# Event Enquiry Operations

## What the flow does

1. Saves the public enquiry with a reference (`EVT-YYYYMMDD-####`), status `new`, submitted and consent timestamps.
2. Captures an event start date and event end date. A single-day event uses the same date for both.
3. Generates a PDF and an editable DOCX from the same shared document data.
4. Stores both files privately on the `local` disk under `storage/app/private/banquet-enquiries/`.
5. Queues the sales email with both attachments and a confirmation email to the enquirer.
6. Marks the enquiry `email_failed` after the final queue attempt fails.

Saving never depends on document generation or email delivery.

## Settings to configure

Open **Website → Branding & Legal** and fill in:

- Hotel name, logo, address, phone, email and theme colour.
- `Event enquiry recipient` — the sales/info mailbox.
- `Event enquiry CC emails` / `Event enquiry BCC emails` — comma-separated.
- `Event enquiry response time` — shown on the page and confirmation email.
- `Event enquiry WhatsApp number` — used in the confirmation email.
- `Maximum event duration (days)` — longest multi-day event allowed, counting both the start and end date. Default `14`.
- Primary/secondary branch names and addresses.
- Privacy Policy content, if not already reviewed.

The sales recipient setting has a legacy fallback to the old enquiry recipient keys.

## Mail environment

Production `.env` should contain the real SMTP or mail-provider settings:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=mail.example.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=events@example.com
MAIL_FROM_NAME="Hotel Events"
```

Use a sending domain that the hotel controls. Do not use a personal mailbox for the envelope sender.

## Queue worker

`QUEUE_CONNECTION=database` is the expected production setting.

After every deploy or `.env` change:

```bash
php artisan queue:restart
```

### Supervisor example

```ini
[program:inncore-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/inncore/artisan queue:work --sleep=3 --tries=3 --timeout=120
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/inncore/storage/logs/worker.log
stopwaitsecs=3600
```

### systemd example

```ini
[Unit]
Description=INNCORE queue worker
After=network.target

[Service]
User=www-data
Group=www-data
Restart=always
RestartSec=5
WorkingDirectory=/var/www/inncore
ExecStart=/usr/bin/php /var/www/inncore/artisan queue:work --sleep=3 --tries=3 --timeout=120
TimeoutStopSec=3600

[Install]
WantedBy=multi-user.target
```

Reload after editing the unit:

```bash
sudo systemctl daemon-reload
sudo systemctl restart inncore-worker
```

## Email deliverability

Publish these DNS records for the sending domain:

- **SPF** — authorise the sending provider, for example:
  ```text
  v=spf1 include:_spf.example-provider.com ~all
  ```
  Use one SPF record only, and stay within the 10-DNS-lookup limit.
- **DKIM** — enable signing at the mail provider and publish the supplied selector record.
- **DMARC** — start with monitoring and tighten after reviewing reports:
  ```text
  v=DMARC1; p=none; rua=mailto:dmarc@example.com; adkim=s; aspf=s
  ```
- Set a matching PTR/rDNS record for the sending IP if using your own SMTP server.
- Keep the From domain aligned with the SPF and DKIM domain.

## Testing the full flow

```bash
php artisan events:test-enquiry
```

This creates a dummy enquiry, generates both documents and queues the email. The paths are printed in the console.

To generate the documents without sending email:

```bash
php artisan events:test-enquiry --no-email
```

## Deploy checklist

```bash
php artisan down --retry=60

php artisan config:clear
php artisan optimize:clear

php artisan migrate --force
php artisan module:migrate Banquet --force

php artisan storage:link

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan queue:restart

php artisan up
```

Then:

1. Fill the enquiry settings listed above, including the maximum event duration.
2. Verify the queue worker is running.
3. Submit a development single-day enquiry and confirm both dates match and the document says `(single-day event)`.
4. Submit a multi-day enquiry and confirm the admin list, admin detail, PDF, Word document, sales email and confirmation email show both dates.
5. Try an end date before the start date and an event longer than the configured maximum; both must be rejected.
6. Check `storage/logs/laravel.log` and the failed-jobs table if delivery fails.

## Multi-day migration notes

The `2026_12_04_000001_add_event_end_date_to_banquet_enquiries_table` migration:

- adds a nullable `event_end_date` after `event_date`;
- backfills every existing row with `event_end_date = event_date`, so historical enquiries remain single-day events;
- is reversible with `php artisan module:rollback Banquet --step=1` in development only.

Documents, emails and admin screens fall back to `event_date` when `event_end_date` is null, so old records keep working even before the backfill runs.

Reference layouts live in `docs/samples/Event-Enquiry-Sample-v2.pdf` and `.docx`.
