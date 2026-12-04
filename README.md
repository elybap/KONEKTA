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
