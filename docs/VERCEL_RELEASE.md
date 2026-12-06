# Vercel release runbook

This runbook covers production releases for KONEKTA on Vercel (container/FrankenPHP), Aiven for MySQL, and Cloudflare R2.

## 1. Branch model

- `main` is the production branch. Protect it in GitHub: require a pull request, at least one review, and passing checks before merge.
- `fix/*` and `feat/*` are work branches. Vercel creates Preview deployments for them.
- Never deploy a feature branch directly to Production. Merge it into `main` through a pull request.
- Do not force-push or rewrite shared branches. Revert a bad change with a new commit/PR.

## 2. One-time Vercel setup

- The project is linked by `.vercel/project.json` (`projectName: konekta`).
- Set **Production Branch** to `main` in Vercel → Settings → Git.
- Leave Preview deployments enabled for all other branches.
- The framework preset is **Other/None**. The runtime comes from `vercel.json` + `Dockerfile`; do not add a dashboard build command or output directory.
- Enable **Deployment Protection** for Preview deployments only. Production must stay public so students can open it.
- Set `APP_URL` to the exact production origin: `https://konekta-orcin.vercel.app`, no trailing slash, never `localhost`.

## 3. Environment isolation

| Scope | Database | R2 buckets | APP_KEY |
| --- | --- | --- | --- |
| Production | Aiven production service | Private + public production buckets | Production key |
| Preview | Separate Aiven database/service | Separate private + public buckets | Separate key |
| Development | Local MySQL (`konekta`) | Local disks or a dev bucket | Local key |

Never point Preview or Development at the production database or production buckets. Delete old Preview branches/deployments periodically.

Store all values in Vercel → Settings → Environment Variables. Never commit a filled-in `.env` file. `.env.vercel.example` is the template.

## 4. Pre-release checks

Run locally before opening the PR:

```bash
php artisan test
npm run build
php artisan view:cache
git status --short
git diff --check
```

Also confirm:

- No `.env`, `.sql`, backup, `node_modules`, `vendor`, or `public/build` files are tracked.
- New migrations work on MySQL (foreign keys and `enum` are supported; avoid PlanetScale).
- No migration deletes or rewrites production data without a backup and a rollback plan.
- `.env.vercel.example` and `README.md` list any new environment variables.
- The upload limits still fit Vercel's 4.5 MB request cap (`UPLOAD_RESOURCE_MAX_KB` below ~4500).

## 5. Release procedure

1. Open a pull request into `main`. Wait for review and all checks.
2. Merge the PR. Record the resulting commit SHA:
   ```bash
   git rev-parse HEAD
   ```
3. Vercel builds Production automatically from `main`. Wait until the deployment is **Ready**.
4. If a new migration was added:
   - Back up the Aiven database first (Aiven backup/snapshot or `mysqldump`).
   - Run the migration from a trusted environment against the Aiven database:
     ```bash
     php artisan migrate --force
     ```
   - Never run migrations inside a web request or on container boot.
   - Use `migrate --force` only; Laravel blocks destructive commands in production.
5. Confirm the deployed commit SHA matches the SHA you reviewed.
6. Run the post-deploy checks in section 7.
7. Complete the mobile test sheet in section 8.

### Rollback

- **App-only rollback:** Vercel → Deployments → select the previous **Ready** deployment → **Promote/Rollback**. This does not undo database changes.
- **Backward-compatible migration:** roll back the app only; leave the migration in place.
- **Destructive migration:** restore the Aiven backup, then ship a forward fix. Do not rely on a down-migration in production.
- **Bad commit:** open a revert PR. Do not `git reset --hard` or force-push `main`.

## 6. Environment variable changes

1. Update the value in Vercel → Settings → Environment Variables (Production scope).
2. Redeploy. Vercel does not apply changed variables to existing deployments.
3. Confirm the new deployment is Ready and the health check passes.

## 7. Post-deploy checks

Replace `<production-url>` with the real HTTPS origin.

```bash
curl -sS -o /dev/null -w "%{http_code}\n" https://<production-url>/up
curl -sS -o /dev/null -w "%{http_code}\n" https://<production-url>/
curl -sS -o /dev/null -w "%{http_code}\n" https://<production-url>/login
curl -sS -o /dev/null -w "%{http_code}\n" https://<production-url>/register
curl -sS -o /dev/null -w "%{http_code}\n" https://<production-url>/.env
curl -sS -o /dev/null -w "%{http_code}\n" https://<production-url>/storage/logs/laravel.log
```

Expected: `/up`, `/`, `/login`, and `/register` return `200`; `/.env` and `/storage/logs/laravel.log` return `404`.

Then verify:

- Register a test student, receive the verification email, and confirm the link opens the production host (not localhost).
- Log in and out as a student and as an admin.
- Upload a resource, open its preview, and download it.
- Upload an avatar and confirm it loads through `AWS_PUBLIC_URL`.
- Redeploy and confirm the avatar and resource still load (R2 persistence).

## 8. Mobile test sheet

Do this on a phone using mobile data, not home Wi-Fi, with the Production URL:

- Home loads; the header menu opens; there is no sideways scrolling.
- Register; receive the verification email on the phone; tap the button; land on the home page with the verified notice.
- Log in and out as a student and as the admin.
- Upload a file from the gallery/camera roll and from Files; open the preview (use the "Open PDF" fallback on mobile); download it.
- Send a heart; open the profile; open the admin dashboard.
- Buttons are at least 44px; text is readable; cards do not overlap.

## 9. Troubleshooting

### Login POST returns 500, but GET /login loads

This is a production cache-store failure, not a credentials problem. The login POST is wrapped in `throttle:login`, so the rate limiter hits the cache before validation runs. If the cache store is unavailable, every throttled route returns 500 while unthrottled pages still work.

Confirm the pattern:

- `POST /login` → `500`
- `GET /passkeys/login/options` → `500`
- `POST /forgot-password` (empty) → `302`
- `POST /register` (empty) → `302`
- `GET /login` → `200`

Fix:

1. Check the production `CACHE_STORE` value. If it is `database`, the `cache` and `cache_locks` tables must exist in the Aiven database.
2. Back up the database, then run `php artisan migrate --force` from a trusted environment with the production environment loaded, and confirm:
   ```sql
   SHOW TABLES LIKE 'cache%';
   ```
3. If `CACHE_STORE` is `redis`, `memcached`, or another external store, provision it or switch to `database` (preferred) and create the tables.
4. This build gives the rate limiter its own `limiter-failover` store: it uses the database cache when available and falls back to `CACHE_LIMITER_PATH` (default `/tmp/konekta-limiter`) when the database cache fails. Redeploying this commit makes login and passkey throttling work even before the cache table is fixed. The file fallback is per-instance, so still fix the cache table for shared, durable limits.
5. Redeploy after the change. A login POST with empty fields should return `302` back to `/login`, and a real login should succeed. Check Vercel → Deployment → Runtime Logs for the exact cache/DB exception if it persists.

### Vercel Authentication blocks a domain

If every path on a domain returns `302` to `https://vercel.com/sso-api?...`, Deployment Protection is on for that domain. This is expected for Preview and team aliases; it must **not** apply to the public Production origin, or students will be asked to sign in to Vercel.

- Vercel → Project → Settings → Deployment Protection → keep **Vercel Authentication** on **Standard Protection** (Preview only), not “All Deployments”.
- The public origin `https://konekta-orcin.vercel.app` must return `200` without a Vercel login.
- Redeploy is not required for this setting to take effect.

### The project domain is not `konekta.vercel.app`

The confirmed production origin is `https://konekta-orcin.vercel.app`. Absolute links, assets, and Livewire endpoints on the live pages use that host. The bare `https://konekta.vercel.app` domain is a different deployment; do not share it.

Project/team aliases such as `konekta-ely-6b6e.vercel.app` and `konekta-git-<branch>-ely-6b6e.vercel.app` sit behind Vercel Authentication and are not the public origin.

### A branch alias returns `DEPLOYMENT_NOT_FOUND`

That branch has no deployment for this project. In particular, `main` may still point at the initial commit. Either merge the release commit into `main` and let it deploy, or set the Production Branch to the branch that actually builds the app.

## 10. Deferred: uploads above 4.5 MB

Vercel Functions cap request bodies at 4.5 MB. The current 4 MB resource and 2 MB avatar limits fit. Supporting larger files requires presigned direct-to-R2 uploads:

1. Add an authenticated endpoint that validates size/MIME and returns a presigned `PUT` URL plus an object key.
2. Upload the file directly from the browser to R2 (enable CORS for the production origin).
3. Add a confirm endpoint that verifies the object with `HEAD`, then creates the database row.
4. Keep the current server-side upload path as a fallback for small files.
5. Do not raise `UPLOAD_RESOURCE_MAX_KB` above ~4500 until this is implemented and tested on mobile.

Large downloads and previews are already streamed, so the 4.5 MB response cap does not apply to them.
