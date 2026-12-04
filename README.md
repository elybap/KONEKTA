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

## Mailpit setup

Laravel sends verification mail through its built-in SMTP mailer. For local development, configure `.env` with `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`, null username/password/encryption, `MAIL_FROM_ADDRESS="no-reply@konekta.test"`, and `MAIL_FROM_NAME="KONEKTA"`. Mailpit captures these messages; they are not delivered to real inboxes. Open [http://localhost:8025](http://localhost:8025) to inspect them.

Laragon can provide Mailpit. Otherwise, install the Mailpit binary or use Homebrew, or start it with Docker:

```bash
docker run -d -p 8025:8025 -p 1025:1025 axllent/mailpit
```

Set `APP_URL=http://localhost:8000` before running `php artisan serve` so signed verification links use the local application host. For production, set the private `.env` SMTP host, port, username, password, encryption, sender address, and sender name to values supplied by your email provider. Never put production credentials in `.env.example`.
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
