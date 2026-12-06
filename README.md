# KONEKTA

A responsive Laravel student peer-support platform for help requests, student responses, academic resources, and appreciation messages.

Release notes: see [CHANGELOG.md](CHANGELOG.md).

## Demo Logins

- Student: `maria@konekta.test` / `password`
- Admin: set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env`, then run `php artisan db:seed --class=AdminSeeder`

The admin seeder is idempotent and only uses values from the environment. Demo users and content are demonstration data; the demo seeder is skipped automatically when `APP_ENV=production`.

## Admin Setup

Add these values to `.env` locally:

```dotenv
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=UseAStrongLocalPassword
```

Then run:

```bash
php artisan db:seed --class=AdminSeeder
```

The resulting account is an active administrator. Passwords are not committed to the repository.

The seeded accounts and content are clearly labeled demonstration data.

## PHP Runtime

Use the PHP 8.4 executable consistently for local Artisan and `php artisan serve` runs. Laragon PHP 8.3 should only be used for the Laragon virtual host or Apache path. The MySQL and Mailpit services can come from Laragon, but Laravel's PHP binary must match the project requirements and have `pdo_mysql` (local MySQL) or `pdo_pgsql` (production PostgreSQL), `openssl`, `mbstring` and `fileinfo` enabled.

For `php artisan serve`, run it with your PHP 8.4 executable (or ensure `php -v` resolves to PHP 8.4). Mailpit SMTP is available at `127.0.0.1:1025` with its web UI at `http://127.0.0.1:8025`.

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js and npm
- MySQL 8.x for local development, or PostgreSQL 13+ for production

## Switching between Mailpit and real SMTP

Laravel sends verification notifications synchronously through its built-in SMTP mailer. The SMTP timeout is 10 seconds. Delivery failures are logged without the exception message or credentials and the page shows a friendly retry message. Verification mail does not need a queue worker; other database-queued jobs may need one.

After every `.env` mail setting change, run `php artisan config:clear` and restart the app.

### Mode A: local Mailpit

Mailpit captures mail and never delivers it to real inboxes. Laragon may provide Mailpit. Otherwise install the Mailpit binary, use Homebrew (`brew install mailpit`), or start Docker:

```bash
docker run -d --name konekta-mailpit -p 8025:8025 -p 1025:1025 axllent/mailpit
```

Start an installed binary with `mailpit`. Keep it running while developing. Its inbox is [http://localhost:8025](http://localhost:8025), and SMTP listens on `127.0.0.1:1025`.

Use this in the private project-root `.env`:

```dotenv
APP_URL=http://localhost:8000
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_TIMEOUT=10
MAIL_FROM_ADDRESS="no-reply@konekta.test"
MAIL_FROM_NAME="KONEKTA"
```

### Mode B: Gmail real delivery

Turn on [2-Step Verification](https://myaccount.google.com/security) for the Gmail account, then create an App Password at [Google App passwords](https://myaccount.google.com/apppasswords). Google only offers App Passwords when 2-Step Verification is enabled, and some account types may not show the option. Use the 16-character App Password, remove its display spaces, and never use your normal Gmail password. Never share or commit the App Password.

Put these values in the private `.env`, replacing the placeholders with your Gmail address and App Password:

```dotenv
APP_URL=http://localhost:8000
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-full-gmail-address@gmail.com
MAIL_PASSWORD=your-16-character-app-password-without-spaces
MAIL_ENCRYPTION=tls
MAIL_TIMEOUT=10
MAIL_FROM_ADDRESS=your-full-gmail-address@gmail.com
MAIL_FROM_NAME="KONEKTA"
```

The From address must match the authenticated Gmail address or a verified alias; Gmail may rewrite or reject other senders. Port `587` uses STARTTLS. If your provider requires implicit SSL, configure its documented port and `MAIL_ENCRYPTION=ssl` (commonly port `465`).

### Other SMTP providers

Use the same `MAIL_MAILER=smtp`, `MAIL_TIMEOUT=10`, `MAIL_FROM_ADDRESS`, and `MAIL_FROM_NAME` keys. Replace the host, port, encryption, username, and password with the provider’s current SMTP credentials. Providers generally require a verified sender or domain before they will deliver to real inboxes.

| Provider | Host and port | Username and password |
| --- | --- | --- |
| [Brevo SMTP](https://help.brevo.com/hc/en-us/articles/7924908994450-Send-transactional-emails-using-Brevo-SMTP) | `smtp-relay.brevo.com`, `587`, `MAIL_ENCRYPTION=tls` | `MAIL_USERNAME` is the SMTP login shown in Brevo; `MAIL_PASSWORD` is an SMTP key. |
| [Mailtrap sandbox](https://docs.mailtrap.io/email-sandbox/setup) | `sandbox.smtp.mailtrap.io`, `2525` | Use the sandbox username and password shown in Mailtrap. This is for testing, not real inbox delivery. |
| Mailtrap sending | Use the SMTP host and port shown in the Email Sending domain settings | Use the SMTP credentials shown there; configure a verified sender/domain. |
| [Resend SMTP](https://resend.com/docs/send-with-smtp) | `smtp.resend.com`, `587`, `MAIL_ENCRYPTION=tls` | `MAIL_USERNAME=resend`; `MAIL_PASSWORD` is an API key. |
| [SendGrid SMTP](https://www.twilio.com/docs/sendgrid/for-developers/sending-email/integrating-with-the-smtp-api) | `smtp.sendgrid.net`, `587`, `MAIL_ENCRYPTION=tls` | `MAIL_USERNAME=apikey`; `MAIL_PASSWORD` is a SendGrid API key. |

Plan availability and sending limits vary by provider and can change. Check each provider’s dashboard for current limits and its sender/domain verification requirements.

### Switch sender and test delivery

To change the displayed sender, update `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME` in `.env`, clear config, and restart the app. For Gmail, the sender must match the authenticated address or a verified alias.

Send a test message to an inbox you can access:

```bash
php artisan konekta:mail-test recipient@example.com
```

The command reports the mailer, SMTP host/port, message ID, and where to look; it does not display the SMTP password. Check Mailpit for Mode A or the real recipient’s inbox and spam folder for Mode B. A successful SMTP acceptance confirms the provider accepted the message, not that it reached the inbox.

### Troubleshooting

| Symptom | What to check |
| --- | --- |
| `ECONNREFUSED` | Start Mailpit and check `127.0.0.1:1025`, or verify the SMTP host and port in `.env`. |
| `535 authentication failed` | Recheck the username and password. Gmail requires an App Password, not the normal account password; remove spaces from the App Password. Provider SMTP keys may differ from API login passwords. |
| `from address not allowed` | Verify the sender or domain with the provider. For Gmail, use the authenticated Gmail address or a verified alias. |
| Messages go to spam | Check SPF, DKIM, DMARC, sender reputation, and the recipient’s spam folder. Follow the provider’s domain-authentication instructions. |
| Verification link opens the wrong host | Make `APP_URL` match the browser host exactly (`http://localhost:8000` or `http://127.0.0.1:8000`), run `php artisan config:clear`, and request a fresh link. |
| New settings appear ignored | Run `php artisan config:clear` after every `.env` change and restart `composer run dev` / the app process. |
| Other queued jobs do not run | Verification mail is synchronous and needs no worker. For jobs using the database queue, run `composer run dev` or `php artisan queue:work`. |
| Resend fails | The page shows a friendly retry message. Check `storage/logs/laravel.log` for the safe failure record, then run `php artisan konekta:mail-test recipient@example.com`. |

Production credentials belong only in private `.env` files. `.env.example` contains placeholders and examples only.

## Setup

1. Create the database:

   ```sql
   CREATE DATABASE konekta CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Configure `.env`:

   ```dotenv
   APP_NAME=KONEKTA
   APP_URL=http://localhost:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=konekta
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Replace `DB_PASSWORD` with your MySQL password. Laragon commonly uses an empty root password.

3. Install dependencies and prepare the application:

   ```bash
   composer install
   php artisan key:generate
   npm install
   npm run build
   ```

4. Migrate and seed demonstration data:

   ```bash
   php artisan migrate:fresh --seed
   ```

5. Start the development environment:

   ```bash
   composer run dev
   ```

   Open `http://localhost:8000`.

## Testing

```bash
php artisan test
```

## If something breaks

Start with the read-only diagnostics, then clear stale caches:

```bash
php artisan about
php artisan konekta:dev-check
php artisan optimize:clear
```

On PowerShell, inspect the log with `Get-Content storage/logs/laravel.log -Tail 100`; on macOS/Linux use `tail -n 100 storage/logs/laravel.log`. The log records the exception class and location. Never paste `.env` values or SMTP credentials into a ticket.

| Symptom | Likely cause | Fix |
| --- | --- | --- |
| Every page returns 500 | Missing `APP_KEY`, database unreachable, or an unreadable storage disk | Run `php artisan key:generate` if `APP_KEY` is empty, confirm `DB_*` values, then check the log. |
| Login loops back to `/login` | Sessions cannot persist | Confirm `SESSION_DRIVER=database`, the `sessions` table exists (`php artisan migrate`), and `APP_URL` matches the browser host. Run `php artisan config:clear`. |
| Login says the account is inactive | `users.is_active` is false | Ask an administrator to reactivate the account. |
| Verification or reset email never arrives | SMTP host/port/credentials are wrong, or the message went to spam | Run `php artisan konekta:mail-test you@example.com`, check Mailpit at `http://localhost:8025` in local mode, and recheck the provider setup above. |
| “We could not send… email right now” | The mailer failed but the page stayed up | Check `storage/logs/laravel.log` for `Verification email delivery failed` / `Password reset email delivery failed`. Fix SMTP, then retry. |
| Uploaded file says “File unavailable” | The stored file is missing or the disk is not reachable | Check `storage/app/private/` locally, or the S3 bucket/key/credentials in production. Run `php artisan konekta:storage-info`. |
| Error 419 | The session or CSRF token expired | Refresh the page and submit the form again. |
| Error 429 | A rate limit was hit (login, uploads, feedback, password reset) | Wait for the window to pass, then retry. |
| Error 403 | The account lacks permission | Sign in with the owner account or an administrator account. |
| Error 404 | The address is wrong, or the record was removed | Use the navigation or go back home. |
| Frontend styles/scripts missing | `public/build` is stale or absent | Run `npm ci` and `npm run build`. |
| Changes to `.env` are ignored | Configuration is cached | Run `php artisan config:clear` and restart the app process. |

Failure containment is intentional:

- **Mail failures cannot break login or page loads.** Verification, resend, and password-reset delivery are wrapped; the user gets a friendly retry message and the log records only the user id and exception class.
- **Queue failures cannot break login or page loads.** `QUEUE_CONNECTION=sync` is the default and verification mail is synchronous; no worker is required. Database notifications are written synchronously.
- **Storage failures cannot break login or page loads.** Missing or unreachable files render the “File unavailable” page instead of throwing.
- **Error pages are self-contained.** The branded 403/404/419/429/500 pages use inline CSS, so they still render when the Vite build or storage layer is unavailable. Set `APP_DEBUG=false` in production so the 500 page never exposes exception details.
- **Test the safety net locally:** `php artisan test --filter=SmokeTest` and `php artisan test --filter=FailureToleranceTest`.

## Features

- Livewire starter-kit authentication
- School-level registration (`Elementary`, `High School`, `Senior High School`, `College`) with optional school name
- Student discovery directory with live search and school-level filters
- **Connect Us** student-to-student connection requests (send, accept, decline, cancel) with live connection counts
- Real-time polling **Messages** workspace for connected students (powered by Livewire `wire:poll`)
- Searchable, filterable, paginated help requests
- Student responses and owner-only resolution
- Resource uploads, strict validation, private storage, and authorized downloads
- Public profiles and owner-only profile editing
- Appreciation messages and database notifications
- Real database-backed dashboard statistics
- Contact feedback storage and inline validation

## Registration, Connections & Messaging Guide

### Updated Student Registration
- Registration no longer asks for **Year Level**, **Section**, or **Course**.
- Students choose a required **School Level** from:
  - `Elementary`
  - `High School`
  - `Senior High School`
  - `College`
- Students may optionally provide a **School Name**. Both **School Level** and **School Name** can be edited later in **Profile Edit** (`/students/{user}/edit`) and **Account Settings** (`/settings/profile`).
- Existing legacy `course`, `year_level`, and `section` columns remain intact in `users` so existing accounts continue to work without data loss.

### Connect Us & Connection Counts
- Visit **Discover Students** (`/students`) or any student's profile (`/students/{user}`) and click **Connect Us** to send a connection request.
- Outgoing requests show **Request Sent** with a **Cancel Request** option.
- Incoming requests appear on the sender's profile and in **My Connections → Incoming Requests** (`/connections`) with **Accept Request** and **Decline Request** actions.
- **Connection Counts** on student profiles and the dashboard are queried directly from `connections` where `status = 'accepted'`. Pending and declined requests are excluded, and each accepted pair is counted once per student.
- Connected students appear in **My Connections → Connected Students** with direct **Message** buttons.

### Student-to-Student Messaging
- Open **Messages** (`/messages`) from the workspace tabs or click **Message** on a connected student's profile or card.
- Only students with an `accepted` connection can start conversations or send messages (enforced server-side via `ConversationPolicy` and `MessagingService`).
- Opening a conversation marks unread incoming messages as read (`conversation_user.last_read_at` and `last_read_message_id`) and clears unread badges.
- **Real-time updates & configuration:** KONEKTA uses Livewire `wire:poll.4s` on the `MessagesWorkspace` component, so no paid WebSocket provider, Pusher account, or Reverb daemon is required. Standard `SESSION_DRIVER`, `DB_CONNECTION`, and `APP_URL` settings in `.env` are sufficient.

### Additional Migrations & Setup Commands
After pulling these updates, run:

```bash
php artisan migrate
npm run build
```

New tables/columns added:
- `users`: `school_level`, `school_name`
- `connections`: `sender_id`, `receiver_id`, `user_one_id`, `user_two_id`, `status`
- `conversations`, `conversation_user`, `messages`

## Where files are stored

The database stores file metadata and relative paths. Locally, uploaded contents live on Laravel filesystem disks under `storage/`; production uses S3 disks so uploads survive redeploys.

- Academic resources use the private disk at `storage/app/private/academic-resources/` locally and the private S3 bucket in production. The `academic_resources` table stores `file_path`, `original_file_name`, `mime_type`, and `file_size` (use the database named by `DB_DATABASE` in `.env`).
- Help-request attachments use the private disk at `storage/app/private/request-attachments/` locally and the private S3 bucket in production. The `help_requests` table stores the attachment path, original name, MIME type, and size.
- Profile avatars use the public disk at `storage/app/public/avatars/` locally and the public S3 bucket in production. The `users.profile_picture` column stores the relative path.

Private resource and attachment files are served through policy-checked application routes. Their absolute server paths are not exposed to students; the admin Resources page shows only the relative resource path. Avatars use a public URL generated from `AWS_PUBLIC_URL` or `AWS_URL`.

To inspect local files, open the project folder in Explorer and browse the directories above. To inspect metadata, use the configured `DB_DATABASE`, then inspect `academic_resources`, `help_requests`, or `users`. Run `php artisan konekta:storage-info` for local file counts, total sizes, missing references, and orphan files.

## Deploying to Vercel

The project deploys as a container: `vercel.json` routes every request to the `app` service built from `Dockerfile` (FrankenPHP, PHP 8.4). The Dockerfile installs dependencies, builds Vite assets, and caches events and views. Uploads are not written to the container filesystem; production uses S3 for persistent files.

Set these variables in the Vercel project for the Production environment. Values stay private; only the names are documented here.

| Variable | Notes |
| --- | --- |
| `APP_NAME` | `KONEKTA` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Generate locally with `php artisan key:generate --show` and paste the value. |
| `APP_URL` | Public HTTPS origin, for example `https://your-app.vercel.app`. |
| `DB_CONNECTION` | `pgsql` for hosted PostgreSQL (for example Neon) or `mysql`. The image includes both PDO drivers. |
| `DATABASE_URL` (PostgreSQL) or `DB_URL` / `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | Hosted database credentials. PostgreSQL reads `DATABASE_URL`; other drivers read `DB_URL`. Never use `127.0.0.1` in production. |
| `DB_SSLMODE` | `require` for most hosted PostgreSQL providers. |
| `SESSION_DRIVER` | `database` (Vercel-safe). |
| `SESSION_SECURE_COOKIE` | `true` when `APP_URL` is HTTPS. |
| `CACHE_STORE` | `database` (Vercel-safe). |
| `QUEUE_CONNECTION` | `sync` unless you run a queue worker. Verification mail is sent synchronously. |
| `LOG_CHANNEL` | `stderr`. |
| `MAIL_MAILER` / `MAIL_HOST` / `MAIL_PORT` / `MAIL_USERNAME` / `MAIL_PASSWORD` / `MAIL_ENCRYPTION` / `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` / `MAIL_TIMEOUT` | Production SMTP. `MAIL_TIMEOUT` defaults to 10 seconds. See the SMTP sections above. |
| `FILESYSTEM_DISK` | `s3` for persistent uploads. |
| `FILESYSTEM_PUBLIC_DRIVER` / `FILESYSTEM_PRIVATE_DRIVER` | Set both to `s3` for persistent uploads. |
| `AWS_ACCESS_KEY_ID` / `AWS_SECRET_ACCESS_KEY` / `AWS_BUCKET` / `AWS_DEFAULT_REGION` | Private S3 bucket for resources and attachments. `AWS_REGION` and `AWS_ENDPOINT_URL_S3` are also accepted. |
| `AWS_PUBLIC_BUCKET` | Public bucket for avatars. Required when the public driver is `s3`; set it to `AWS_BUCKET` only if you intentionally use one bucket. |
| `AWS_PUBLIC_URL` or `AWS_URL` | Public base URL for the public bucket. Required when the public driver is `s3`. |
| `UPLOAD_RESOURCE_MAX_KB` | Resource/attachment limit in KB. Defaults to `4096` (4 MB). |
| `UPLOAD_AVATAR_MAX_KB` | Avatar limit in KB. Defaults to `2048` (2 MB). |

### Production S3 setup

1. Create a private bucket for academic resources and help-request attachments. Create a separate public bucket for avatars when possible. A single bucket works only if its policy grants public read access to the avatar prefix and keeps resource and attachment prefixes private.
2. Set `AWS_BUCKET` to the private bucket, `AWS_PUBLIC_BUCKET` to the public bucket, and `AWS_PUBLIC_URL` to the public bucket base URL. If you intentionally use one bucket, set `AWS_PUBLIC_BUCKET` to the same name as `AWS_BUCKET`. For AWS S3, the URL is usually `https://{public-bucket}.s3.{region}.amazonaws.com`. For an S3-compatible provider, use its public endpoint.
3. Set `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, and, for non-AWS providers, `AWS_ENDPOINT_URL_S3`. Set `FILESYSTEM_DISK=s3` and both filesystem drivers to `s3`.
4. Grant public bucket access only to the avatar prefix. Do not make the private bucket public. Public avatars use stable public URLs; signed URLs are the stricter alternative but require application changes because the current avatar UI expects a public URL.
5. After deploying, upload an avatar and a resource, confirm the avatar URL loads, confirm the private resource still downloads through its authorized route, then redeploy and confirm both objects persist.

Deployment notes:

- The Vercel container filesystem is ephemeral. Without an S3 bucket, uploads and avatars disappear on redeploy. Use the S3 drivers above for production uploads.
- If the public driver is `s3` but `AWS_PUBLIC_BUCKET` or the public URL is missing, production logs a warning and avatar URLs are invalid. Set the public bucket name and `AWS_PUBLIC_URL`/`AWS_URL` before uploading avatars.
- Migrations are not run automatically. After deploying a schema change, run `php artisan migrate --force` against the production database from a trusted environment or a one-off task.
- Do not commit `.env.local` (created by `vercel env pull`). It overrides `.env` locally and may contain production secrets.
- Redeploy after changing environment variables, confirm the deployment is Ready, and verify the commit SHA matches the revision you reviewed.
- If `APP_KEY` is missing, requests fail with an encryption-key error. If sessions fail, confirm `SESSION_DRIVER=database` and that the `sessions` table exists.

### Production go-live checklist

1. Set every variable in the table above in Vercel (Production scope). Confirm `AWS_BUCKET`, `AWS_PUBLIC_BUCKET` (if separate), and `AWS_PUBLIC_URL`/`AWS_URL` are present.
2. Back up the production database before any migration.
3. Run `php artisan migrate --force` only if a new migration was added.
4. Deploy, confirm the Vercel build is Ready, and that the deployed commit SHA equals local `git rev-parse HEAD`.
5. Post-deploy checks: open a resource preview as a second verified account; upload a 3 MB resource (accepted) and a 5 MB resource (rejected with the limit message); upload a profile picture; confirm the verification page has no Mailpit line and the login button shows no stray glyph.

## Project Structure

- `app/Http/Controllers` — controllers
- `app/Http/Requests` — Form Requests
- `app/Models` — Eloquent models and relationships
- `app/Policies` — ownership policies
- `database/migrations` — schema
- `database/seeders/DemoSeeder.php` — demo data
- `resources/views/pages` — Blade pages
- `resources/views/layouts/app.blade.php` — shared layout
- `resources/css/app.css` — design system
- `tests/Feature` — PHPUnit feature tests
