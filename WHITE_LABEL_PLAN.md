# INNCORE white-label remediation plan

## Scope and constraints

- Product: INNCORE (multi-hotel PMS + booking website). Brickspoint is the first customer, not the product identity.
- Every guest-facing value must come from settings. No Brickspoint name/address/phone/email/social/coordinates may be hard-coded in Blade, config or controllers.
- Staff/admin screens keep INNCORE branding.
- Never edit or delete Paystack logic, pricing calculations, existing booking data, or an already-run migration.
- Policy copy is `DRAFT` for legal review. No invented awards, certifications, distances or other hotel facts.
- One Conventional Commit per task; feature tests added for new behaviour; `php artisan test` run after each task.

## Findings summary

### Stack and structure

- `composer.json`: Laravel `^12.61` (installed 12.70), PHP `^8.2` (CLI 8.5.8), PHPUnit 11.
- Admin UI is Blade + Livewire 4 + Alpine + Bootstrap + Yajra DataTables; no Filament/Inertia. Modules use `nwidart/laravel-modules`.
- `AGENTS.md` says Laravel 11; the code is Laravel 12. Documentation should be corrected separately.
- Public routes live in `Modules/Website/routes/web.php`; root `routes/web.php` only has `/`, auth and profile.
- No multi-property/domain/tenant scoping exists. Two properties are hard-coded in nav, footer and `location.blade.php`; Wuse links out to `brickspoint.ng`.

### Existing settings mechanism

- `Modules/Website/app/Models/Settings.php` + `settings` table (`key` unique, `value`, `type`).
- Generic admin CRUD at `Modules/Website/app/Http/Controllers/Admin/SettingController.php` with `string|image|video|json` types and public-disk uploads.
- Settings are passed ad hoc by `WebsiteController`; many guest views receive no `$settings`.
- `AppServiceProvider` only shares `theme`/`logoSetting` with the staff layout.
- No brand/SEO/social/share-image/powered-by keys exist. `gm_name`/`chef_name`/`spa_director` are referenced but never seeded.

### Guest branding and SEO

- `Modules/Website/resources/views/layouts/master.blade.php` hard-codes title fallbacks, description/keywords, author, OG/Twitter tags, geo tags, favicons, logo alt text, two branches, contact details, social URLs, copyright, JSON-LD Hotel data, and a Tawk.to property ID.
- Guest views hard-code titles/body copy containing Brickspoint in `about`, `contact`, `location`, `dining`, `facilities`, `offers`, `meetings`, `meeting-enquiry`, `event-lead`, `menu`, `book`, `booking`, `testimonials`, `newsletter/unsubscribe`, plus emails.
- `public/site.webmanifest` and `config/mail.php` also contain Brickspoint defaults.
- Privacy/Terms links in `master.blade.php` and `auth/register.blade.php` are inert `href="#"`.

### Policies and booking consent

- Public `POST /booking` uses inline validation in `WebsiteController::storeBooking()`; `StoreBookingRequest` exists but is unused and lacks ID/consent fields.
- The identity section is in `booking/partials/booking-form.blade.php` around lines 232-282; payment section around 620-665. No consent checkboxes exist.
- ID number is stored in plain text on `guests.identification_number` (also mirrored in `guest_profiles` and `registrations`).
- Bookings already have a `source` column (`website`) and `total_amount`. No consent timestamps, `agreed_total`, `discount_amount`, `meal_plan`, `guest_count`, `source_channel` or `checkout_amount` columns exist.
- Front desk reconciliation is computed in `registrations/show.blade.php` from `booking.amount_paid`, `booking.total_amount` and staff payments.

### Marketing / images / placeholders

- `DiningSeeder.php` seeds a `Michelin-starred chef` claim; `index.blade.php` has `award-winning`, `world-class`, `best/finest` copy.
- `public/images/` lacks `spa.jpg`, `fitness.jpg`, `pool.jpg`, `default-hotel.jpg`, `default-room.jpg`, `about-hero.jpg`, `team-member*.jpg`, `og-default.jpg`, `contact-hero.jpg`, dining images and `hero-fallback.jpg`.
- Many views fall back to external Unsplash images.
- `about.blade.php` always renders `Meet Our Team` with `N/A` names and template bios (`Jane`, `John`, `Emily`).
- `index.blade.php` shows `TrustScore 0.0` and `100% Verified` even with zero reviews; carousel is conditional but trust bar is not.
- `location.blade.php` hard-codes `Famous Museum / Shopping District / Airport` distances and two branch blocks.

### Mobile / error handling / security

- Tawk.to script is unconditional with a hard-coded property ID. `.mobile-sticky-bar` has `z-index: 9998`; Tawk defaults to a higher z-index at bottom-right. No body bottom padding or `env(safe-area-inset-bottom)`.
- Existing `404`, `419`, `500`, `401`, `402`, `403`, `429`, `503` error views extend `errors::minimal`; `500` contains a Brickspoint support email.
- `GET /contact-us` exists; `GET /contact` does not. `POST /contact/send` already has CSRF, honeypots, time token, IP throttling and optional reCAPTCHA. Logout links are POST forms via JS, which is safe but fails without JS.
- `.env` has `APP_ENV=local`, `APP_DEBUG=true`; `.env.example` also defaults to local/debug. `public/.htaccess` has no dotfile/storage/vendor deny rules or `X-Powered-By` removal. Web-server-level `expose_php=Off` cannot be enforced from the Laravel repo alone.
- Baseline `php artisan test` initially failed because `bootstrap/cache/config.php` existed, overriding `phpunit.xml`. `php artisan config:clear` fixed the harness; this is not a code change.

## Architecture decisions

1. **Reuse the existing `Settings` model; add no new package.** Extend the table with a nullable `domain` column and index. Global rows use `domain = null`; a domain-specific row overrides the global value for the current host.
2. Add a cached accessor helper `setting($key, $default = null)` backed by `Settings`, plus `site_settings()` for the full current-domain map. Register a view composer so all `website::*` guest layouts receive `$siteSettings` even when a controller forgets to pass them.
3. Add a single `Admin\SiteSettingsController` "Branding & legal" page for the new keys, keeping the existing generic settings CRUD for advanced use. Reuse Spatie permissions `website.settings.*`.
4. Add `policies` and `nearby_places` tables/models under `Modules/Website`, with admin CRUD under `website/admin`, matching existing module conventions.
5. Use a global anonymous Blade component `<x-site-image>` for images with `onerror` fallback to a generated 1200x630 placeholder asset.
6. Use FormRequests for new public booking consents; keep Paystack/pricing code untouched. Consent timestamps go on `bookings` as nullable columns so existing rows remain valid.
7. Error pages extend a settings-branded partial, not the full guest layout, so they render even when the DB is unavailable; a cached settings snapshot is used with neutral fallbacks.
8. No conversion of existing ID data. Encryption is proposed only; conversion needs an explicit decision and a separate migration.

## Task plan (one commit each)

### Task 1 — White-label branding (settings, meta, footer, schema, admin fields)

- Migration: add nullable `domain` + index to `settings`; add `domain` to `Settings::$fillable`.
- Helper: `setting()`, `site_settings()` with in-process cache and `Cache` store; clear cache on admin save.
- View composer for all `website::*` views.
- New keys: `hotel_name`, `city`, `address`, `phone`, `email`, `title_template`, `logo`, `favicon`, `share_image`, `social_facebook`, `social_instagram`, `social_x`, `google_business_profile_url`, `powered_by_enabled`, `description`, `keywords`, `geo_latitude`, `geo_longitude`, `copyright_text`, `branch_primary`, `branch_secondary`.
- Master layout: settings-driven `<title>`, meta author, OG/Twitter, favicon, footer, branch links, contact info, copyright, powered-by credit. `INNCORE` never appears in guest titles/meta.
- New `partials/schema-hotel.blade.php` partial for JSON-LD `Hotel`.
- Placeholder share image (1200x630) and `Storage::url()`-based image resolution; verify via feature test and `storage:link` instruction.
- Admin "Branding & legal" page with image validation (`mimes:jpeg,png,webp,jpg,svg`, max 2MB) and file uploads to the public disk.
- Feature tests: setting overrides by domain, title/meta contain configured hotel name and not INNCORE, footer/powered-by toggle, JSON-LD partial contains configured hotel, og:image resolves to an existing asset, admin update validates uploads.

### Task 2 — Legal and policy pages + booking consents

- `policies` table (`slug`, `title`, `body`, `status`, `is_draft`, timestamps) + `Policy` model + seeder with DRAFT Privacy Policy, Terms of Service, Cancellation and Refund Policy. Neutral placeholders only, e.g. `[INSERT RETENTION PERIOD]`.
- Named public routes `policies.privacy`, `policies.terms`, `policies.cancellation`; public controller/views. Replace all Privacy/Terms `href="#"` in footer and register form (and any other linked forms) with `route()` links.
- Add `identity_consent_at` and `policy_acknowledged_at` nullable timestamps to `bookings` (reversible migration).
- Add FormRequest for public booking submission with `identity_consent` and `policy_acknowledgement` `accepted` rules; switch `storeBooking()` to it and persist timestamps. Update draft whitelist (PHP + JS) and existing test payloads.
- Add notice before identity fields explaining purpose, retention and access using settings keys `id_collection_notice`, `id_retention_period`, `id_access_note` (DRAFT wording). Add acknowledgement before payment with link to cancellation policy.
- Audit NIN/passport/licence storage and document an `encrypted` cast + dual-write/backfill plan; do not convert existing data in this commit.
- Feature tests: policy routes render DRAFT marker/body, missing consents fail validation with errors, accepted consents store timestamps, footer/register links point to named routes.

### Task 3 — Marketing claims

- Replace award-winning/Michelin/world-class/best/finest copy in `index.blade.php`, `about.blade.php`, `DiningSeeder.php`, controller meta defaults and affected emails with settings-backed neutral defaults.
- Add editable keys `dining_description`, `spa_description`, `restaurant_name`, `spa_name`, `hero_headline`, `about_story`, `site_description`.
- Feature test asserts no banned phrases in guest home/about responses and that configured neutral copy renders.

### Task 4 — Images and placeholder content

- Add `<x-site-image>` component + 1200x630 placeholder asset; replace broken `asset('images/...')` and Unsplash fallbacks in guest views with settings-backed paths and component fallback.
- Wrap `Meet Our Team` in a real emptiness check using team settings; remove `N/A`, template names and fixed bios.
- Hide the home trust bar and testimonial section when there are zero approved reviews; keep the review CTA separately gated.
- Migration + model + admin CRUD for `nearby_places(name, distance, unit, branch, sort_order)`, plus `branch_*` settings for branch labels/map URLs/addresses. Replace hard-coded nearby-place lists in `location.blade.php`; hide each section when empty.
- Feature tests: component renders fallback for missing image, team section hidden with no team settings, testimonials hidden with no approved reviews, nearby places render/hide by branch.

### Task 5 — Mobile layout

- Move Tawk property id to `config/services.php` + `TAWK_PROPERTY_ID`; only emit script when configured.
- Set `Tawk_API.customStyle` mobile offset above the sticky bar, raise sticky-bar z-index above the widget, add `env(safe-area-inset-bottom)` padding to bar and body.
- Verify markup at 360px and 390px using browser screenshots if available; otherwise document manual check.
- Feature test asserts Tawk script is absent when config empty and present with configured id; CSS assertion for safe-area offset.

### Task 6 — Error handling and security

- Set `APP_ENV=production` and `APP_DEBUG=false` in `.env.example`; update the local `.env` only for the production deployment note (keep local dev usable via documented override). Note config cache rebuild in deployment commands.
- Add branded `404`, `405`, `419`, `500` error views (keep existing others), no exception details, no Brickspoint support address.
- Add `GET /contact` alias to the existing contact view and keep `POST /contact` (or `/contact/send`) with FormRequest/throttle/honeypot; add named routes.
- Audit POST-only routes linked from navigation; fix logout anchors to be real forms without JS reliance where practical.
- Harden `public/.htaccess` (deny dotfiles, `storage`, `vendor`, `bootstrap/cache`, unset `X-Powered-By`); document `expose_php=Off`/`ServerTokens Prod` at the web-server level.
- Feature tests: error views return 404/405/419/500 with branded title and no exception text, GET `/contact` 200, POST contact validates/honeypots, no `X-Powered-By` header.

### Task 7 — Booking data (optional, last)

- Reversible migration adding `source_channel` (enum: direct, booking_com, expedia, walk_in, other; default `direct`), `agreed_total` (default 0), `discount_amount` (default 0), `meal_plan` (nullable string), `guest_count` (default 1) to `bookings`.
- Add to `Booking::$fillable`/casts, public booking create arrays, draft whitelist and front-desk reservation view.
- Warn at check-out when amount charged differs from `agreed_total` without modifying payment logic.
- Feature tests: defaults on existing rows, new fields persisted, mismatch warning rendered.

## Deployment commands (run after deploy)

```powershell
php artisan migrate --force
php artisan module:migrate --force
php artisan db:seed --class=WebsiteDatabaseSeeder --force
php artisan config:clear && php artisan config:cache
php artisan route:clear && php artisan route:cache
php artisan view:clear
php artisan storage:link
php artisan optimize:clear
```

If any table already exists in production, use the specific migration instead of a blanket seeder.

## Manual test checklist

- `/` and every public page: page title/meta/OG/Twitter/JSON-LD show configured hotel name; no `INNCORE` or Brickspoint values; footer has policy links and configurable powered-by credit.
- `/privacy-policy`, `/terms-of-service`, `/cancellation-and-refund-policy`: render DRAFT content.
- `/contact` GET loads form; POST validates, honeypot/tr throttle works; no duplicate submissions.
- Booking: Step 2 shows ID notice + required consent; Step 4 shows cancellation acknowledgement + required checkbox; missing consent blocks submit; accepted consent writes timestamps.
- Paystack test payment: use Paystack test keys only; verify confirmation and webhook; do not alter pricing logic.
- `/about`: team section absent when no team settings; no `N/A`, `Jane`, `John`, `Emily`.
- `/` with zero approved reviews: testimonial/trust bar hidden.
- `/location`: no hard-coded museum/shopping/airport distances; branch lists hide when empty.
- 360px and 390px: chat widget sits above sticky Book Now/Call bar; bar respects safe-area inset; no overlap.
- Force 404/405/419/500: branded friendly pages, no stack traces or version details.
- Check response headers: no `X-Powered-By`; direct requests to `/.env`, `/storage/`, `/vendor/` are denied.

## Open decisions / incomplete items

- Legal wording is DRAFT; retention period, access roles and cancellation terms need legal sign-off.
- ID-number encryption: existing NIN/passport/licence values are plain text. Proposed plan: add encrypted casts plus nullable parallel columns, dual-write, backfill in chunks, verify, then drop old columns. **Awaiting your approval before converting existing data.**
- Multi-property: settings are keyed by domain, but a full property/tenant registry is out of scope. Confirm whether future hotels are separate deployments/domains or one database with multiple properties.
- Tawk.to: confirm whether the live chat should be kept at all; current implementation is now config-driven and can be disabled by leaving the env var empty.
- Production web-server config (`expose_php`, `ServerTokens`, docroot) must be applied outside this repo; only `.htaccess` hardening can be committed here.
- Task 7 is optional and will be done last if all earlier tasks and tests pass.
