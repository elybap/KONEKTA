# Changelog

All notable changes to KONEKTA are documented in this file.

## [2026-12-05] Production readiness update

### Config and environment

- `.env.example` now defaults to the `log` mailer with no real credentials.
- Mailpit and production SMTP setups are documented as separate, commented blocks.
- `QUEUE_CONNECTION` in `.env.example` is `sync`, so verification mail never waits for a missing worker.
- The example database name is `konekta` instead of a temporary name.
- `config/mail.php` no longer falls back to the Mailpit port (1025) in production.
- `config/filesystems.php` accepts `AWS_REGION` and `AWS_ENDPOINT_URL_S3` in addition to the standard AWS keys.

### Database and seeders

- `DatabaseSeeder` skips `DemoSeeder` when the application runs in production.
- Demo users remain pre-verified. No schema migration was required; indexes and foreign keys were already present.

### Email verification

- The verification notice now reads: "Verification email sent to {email}. Check your inbox and spam folder."
- The Mailpit hint appears only when `APP_ENV=local`.
- The heart-action resend toast no longer says "If mail is configured".
- Pending submit-button loading state is cleared on page load, so the resend button does not stay faded.
- Guest resend and authenticated resend remain throttled at `throttle:6,1`; verified users are skipped.

### Views and UI

- Footer labels now match the primary navigation: "Help Community" and "Resource Library".
- The student workspace drawer uses "Help Community" for consistency.
- Added a branded 404 page.
- Added a `/free-access` route alias for the free-access page.
- Footer year remains dynamic via `now()->year`.

### Uploads

- Resource and help-request attachment rules now allow 4 MB, matching the client-side limit. MIME types stay restricted and stored filenames stay randomized.

### Deployment

- `Dockerfile` installs both `pdo_pgsql` and `pdo_mysql`.
- `Dockerfile` no longer creates a public storage link; production uses S3 for persistent uploads.
- README documents Vercel environment variables, production S3 buckets, public/private URL requirements, manual migrations, and redeploy checks.

### Tests and docs

- Added `ReleaseReadinessTest` covering notice copy, local-only Mailpit copy, resend success and failure, demo seeding guard, demo verification, the branded 404, and `/free-access`.
- Updated README with Vercel deployment, troubleshooting, and a changelog link.
