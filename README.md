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

## Email verification and SMTP

Laravel sends verification notifications using its built-in SMTP mailer. Registration sends a signed link that expires after 60 minutes. Users can request a replacement from the verification notice; resend requests are limited to six per minute. After the link is used, the account is marked verified.

### Local development with Mailpit

Mailpit captures mail locally; messages do not reach real inboxes. Laragon can provide Mailpit. Otherwise, install the Mailpit binary, install it with Homebrew (`brew install mailpit`), or use Docker:

```bash
docker run -d --name konekta-mailpit -p 8025:8025 -p 1025:1025 axllent/mailpit
```

For a Homebrew or binary installation, start it with `mailpit`. Keep it running while testing. Open [http://localhost:8025](http://localhost:8025) to view captured mail.

Set these values in the private project-root `.env`:

```dotenv
APP_URL=http://localhost:8000
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="no-reply@konekta.test"
MAIL_FROM_NAME="KONEKTA"
```

Clear cached configuration and start the app:

```bash
php artisan config:clear
composer run dev
```

Register a test student, then check the message recipient and verification link in Mailpit. Open the link using the same host shown in `APP_URL`; for the settings above, that is `http://localhost:8000`.

### Production SMTP

Copy provider values into the private `.env`. These are placeholders, not working credentials:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your-sender-address@example.com
MAIL_FROM_NAME="KONEKTA"
APP_URL=https://your-production-domain.example
```

Replace every example value with the provider’s settings. Never commit `.env` or put real credentials in `.env.example`. To change the displayed sender, update `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME` in `.env`, run `php artisan config:clear`, and restart the app. Gmail typically requires `MAIL_FROM_ADDRESS` to match the authenticated Gmail account; use an App Password when required by Google.

### Test delivery

Send a test message to a mailbox you can access:

```bash
php artisan konekta:mail-test recipient@example.com
```

For Mailpit, look at [http://localhost:8025](http://localhost:8025). For production SMTP, check the recipient inbox and spam folder. The command prints the active mailer, SMTP host and port, message ID, and where to look; it does not print the SMTP password.

### Troubleshooting

| Symptom | What to check |
| --- | --- |
| `ECONNREFUSED` | Start Mailpit and confirm SMTP is listening on `127.0.0.1:1025`, or verify the production SMTP host and port. |
| Verification link opens the wrong host | Set `APP_URL` to the exact app URL, run `php artisan config:clear`, and register again for a fresh signed link. |
| No message in Mailpit | Confirm `MAIL_MAILER=smtp`, host `127.0.0.1`, port `1025`, then run `php artisan konekta:mail-test recipient@example.com`. |
| No message in Gmail or another inbox | Check spam, the SMTP host/port, provider logs, and that the sender address is allowed by the provider. |
| Gmail reports authentication failure (`535`) | Use the Gmail account as `MAIL_USERNAME` and a Google App Password as `MAIL_PASSWORD` when App Passwords are enabled. Never use or share your normal Google password. |
| A resend is rejected | Resend is throttled to six requests per minute. Wait a minute before trying again. |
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
