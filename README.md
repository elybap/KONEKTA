# KONEKTA

A responsive Laravel student peer-support platform for help requests, student responses, academic resources, and appreciation messages.

## Demo Logins

- Student: `maria@konekta.test` / `password`
- Admin: set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env`, then run `php artisan db:seed --class=AdminSeeder`

The admin seeder is idempotent and only uses values from the environment. Demo users and content are demonstration data.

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

Use the PHP 8.4 executable consistently for local Artisan and `php artisan serve` runs. Laragon PHP 8.3 should only be used for the Laragon virtual host or Apache path. The MySQL and Mailpit services can come from Laragon, but Laravel's PHP binary must match the project requirements and have `pdo_mysql`, `openssl`, `mbstring` and `fileinfo` enabled.

For `php artisan serve`, run it with your PHP 8.4 executable (or ensure `php -v` resolves to PHP 8.4). Mailpit SMTP is available at `127.0.0.1:1025` with its web UI at `http://127.0.0.1:8025`.

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js and npm
- MySQL 8.x

## Email with Nodemailer

Laravel renders each notification and mailable. Its `nodemailer` mailer posts that rendered message to the local Node service, and Nodemailer delivers it over SMTP. The service listens only on `127.0.0.1:3001`; `/health` reports SMTP readiness without exposing credentials. Mailer choice is switchable without code changes.

### First-time setup

1. Install the service's pinned packages and create its local, ignored environment file:

   ```powershell
   npm --prefix mail-service install
   Copy-Item mail-service/.env.example mail-service/.env
   ```

2. Generate a private token on your machine:

   ```powershell
   php -r "echo bin2hex(random_bytes(32));"
   ```

   Put the generated value in `mail-service/.env` as `MAIL_SERVICE_TOKEN` and in the project root `.env` as `MAIL_SERVICE_TOKEN`. Keep both `.env` files private; both are git-ignored.

3. In the root `.env`, select the transport:

   ```dotenv
   MAIL_MAILER=nodemailer
   MAIL_SERVICE_URL=http://127.0.0.1:3001
   MAIL_SERVICE_TOKEN=the-same-private-token
   MAIL_FROM_NAME="KONEKTA"
   MAIL_FROM_ADDRESS=seitichia@gmail.com
   ```

   Use your actual sender address for Gmail. Never put the generated token or SMTP password in `.env.example`.

### SMTP modes

**Mailpit (local, recommended for development):** In `mail-service/.env`, use `SMTP_HOST=127.0.0.1`, `SMTP_PORT=1025`, `SMTP_SECURE=false`, and leave `SMTP_USER` and `SMTP_PASS` empty. Captured messages do not reach real inboxes. View them at [http://localhost:8025](http://localhost:8025).

**Gmail SMTP:** In `mail-service/.env`, set `SMTP_HOST=smtp.gmail.com`, `SMTP_PORT=587`, `SMTP_SECURE=false`, `SMTP_USER=seitichia@gmail.com`, and `SMTP_PASS` to a Gmail App Password. App Passwords require 2-step verification. The `MAIL_FROM_ADDRESS` in the root `.env` is `seitichia@gmail.com` and must match `SMTP_USER` because Gmail rewrites other sender addresses. If port 587 is blocked by a firewall, use port `465` and `SMTP_SECURE=true`.

### Start and test

`composer run dev` first checks for Node.js 20+, npm, and a configured service token. It then starts Laravel's existing development processes (web server, queue listener, and Vite) together with `npm --prefix mail-service start`. The service verifies its SMTP connection at startup. To run only the service, use `npm --prefix mail-service run dev`.

Check service health at [http://127.0.0.1:3001/health](http://127.0.0.1:3001/health). Send a Laravel test message and a direct SMTP test with:

```powershell
php artisan konekta:mail-test recipient@example.com
npm --prefix mail-service run test-send -- recipient@example.com
```

The Laravel command reports the active mailer, Node reachability, SMTP mode/readiness, message ID when available, and where to find the message. For Mailpit, use its web UI; for Gmail, check the recipient inbox and spam folder.

To switch back without code changes, set `MAIL_MAILER=smtp` and configure `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_TIMEOUT` in the root `.env`; or set `MAIL_MAILER=log` to write messages to `storage/logs/laravel.log`.

### Troubleshooting

| Symptom | Check |
| --- | --- |
| `ECONNREFUSED` | Start the Node service and, for Mailpit, ensure Laragon Mailpit is running on `127.0.0.1:1025`. |
| HTTP `401` | The private `MAIL_SERVICE_TOKEN` values in root `.env` and `mail-service/.env` must match. |
| `EAUTH 535` | Confirm the Gmail address and App Password; regenerate the App Password if needed. |
| `ETIMEDOUT` or firewall block | Outbound port 587 may be blocked; try Gmail port 465 with `SMTP_SECURE=true`. |
| Message is missing | Check spam and verify Gmail's sender address matches the authenticated Gmail account. |
| Gmail daily limit | Personal Gmail sending is limited (often about 500 messages per day); reduce volume or use a mail delivery provider for production. |
| Queued mail never sends | Run `composer run dev` (it starts Laravel's queue listener) or run `php artisan queue:work` separately. The verification notification is deferred until after the response; other queued jobs need a worker. |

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
   php artisan storage:link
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

## Features

- Livewire starter-kit authentication
- Searchable, filterable, paginated help requests
- Student responses and owner-only resolution
- Resource uploads, strict validation, private storage, and authorized downloads
- Public profiles and owner-only profile editing
- Appreciation messages and database notifications
- Real database-backed dashboard statistics
- Contact feedback storage and inline validation

## Where files are stored

MySQL stores file metadata and relative paths; uploaded file contents live on Laravel filesystem disks under `storage/`:

- Academic resources use the private disk at `storage/app/private/academic-resources/`. MySQL database `konekta`, table `academic_resources`, stores `file_path`, `original_file_name`, `mime_type`, and `file_size` (use the database named by `DB_DATABASE` in `.env` if it differs).
- Help-request attachments use the private disk at `storage/app/private/request-attachments/`. The `help_requests` table stores the attachment path, original name, MIME type, and size.
- Profile avatars use the public disk at `storage/app/public/avatars/`. The `users.profile_picture` column stores the relative path. Run `php artisan storage:link` so the public files are available through `public/storage/`.

Private resource and attachment files are served through policy-checked application routes. Their absolute server paths are not exposed to students; the admin Resources page shows only the relative resource path.

To inspect files, open the project folder in Explorer and browse the directories above. To inspect metadata in Laragon, select **Database**, open HeidiSQL or phpMyAdmin, choose the configured `konekta` database, then inspect `academic_resources`, `help_requests`, or `users`. Run `php artisan konekta:storage-info` for file counts, total sizes, missing references, and orphan files.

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
