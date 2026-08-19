# 11 — Deployment Guide

**Project:** Hotel Management System
**Scope:** Laravel 10 API + React 18 SPA + MySQL, deployed as a single-origin application
**Depends on:** `05_DATABASE_DESIGN.md` (migration/seeder order), `06_API_STANDARDS.md` (Sanctum SPA auth — this shapes the deployment topology directly, see §5), `09_CODING_STANDARDS.md` §3.12/§9 (queue and cache choices already decided there, not re-litigated here)
**Status:** Guidance and checklists — no deployment scripts or CI/CD pipelines are included as core content, per the brief; where either is mentioned, it's explicitly optional

## 1. Overview

This guide is calibrated for what it actually says on the label: a university project, not a funded startup with a platform team and an unlimited cloud budget. Every recommendation below is chosen to be affordable and manageable by one or two people, while still holding to real production practices where those practices are what actually protects the data this system handles (real names, ID numbers, payment records) — "it's a student project" is a reason to pick simpler tools, not a reason to skip HTTPS or commit `.env` to git.

**One fork worth naming before anything else:** this guide assumes the deployed environment is primarily for demonstration and grading, not live operation by a real hotel. If that assumption is wrong — if there's any real chance this system goes on to actually run a real property — the seeder strategy (§7) and backup strategy (§12) both change in a specific, important way, and that's called out explicitly where it matters rather than assumed away.

**On CI/CD:** `09_CODING_STANDARDS.md` §7 already assumes Pint/ESLint run in CI. That's worth keeping, but a full pipeline isn't included here as a required deliverable — §14 notes what a minimal one would look like in a sentence, not a worked YAML file, and it's explicitly optional for a project on this timeline.

## 2. Development Environment Setup

**Requirements:** PHP 8.2+, Composer, Node.js 18+ with npm, MySQL 8.0+, Git.

**Recommended path — Laravel Sail** (Docker-based, officially maintained by Laravel): gives every contributor an identical PHP/MySQL/Node version with one `docker compose up`, which matters even for a two-person team — "works on my machine" version drift is a real, avoidable source of lost time on a three-week clock.

**Simpler alternative, no Docker required:** a native install (PHP + Composer + MySQL + Node directly on the OS) or a bundled local stack such as Laragon (Windows) — genuinely fine for a solo developer who doesn't need environment parity with anyone else.

**Setup steps, either path:**
1. Clone the repository.
2. `composer install`
3. `npm install`
4. `cp .env.example .env` then `php artisan key:generate`
5. Set the local database credentials in `.env`
6. `php artisan migrate --seed` — runs every migration from `05_DATABASE_DESIGN.md` §10 and the required seeders from §11
7. `php artisan serve` (or Sail's equivalent) alongside `npm run dev` (Vite's dev server, with hot module reload for the React app)

## 3. Production Environment Requirements

| Component | Recommendation | Why |
|---|---|---|
| OS | Ubuntu 22.04 LTS (or current LTS) | Widest support, longest security-patch window, best-documented for this exact stack |
| Web server | Nginx + PHP-FPM | The standard, well-documented pairing for Laravel; Apache works too and is what some shared/cPanel hosts provide by default — either is fine, Nginx is the more common modern default |
| PHP | 8.2+, with `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo` extensions | Laravel 10's baseline requirement |
| Database | MySQL 8.0+ | Matches `05_DATABASE_DESIGN.md` exactly — no substitution to a different engine without re-verifying every `CHECK` constraint and JSON column behavior |
| Node.js | Needed only at **build time** | React is compiled to static files by `npm run build` (§5) — nothing about production needs a persistent Node process serving the frontend |
| TLS | Let's Encrypt via Certbot (free, auto-renewing) | Non-negotiable regardless of budget — this system handles guest ID numbers and payment records; there's no version of "it's just a student project" that makes serving that over plain HTTP acceptable |
| Sizing | 1–2 vCPU, 2GB RAM is realistically sufficient | This serves a handful of staff at one property, not public internet traffic — sizing for that reality, not for hypothetical scale this project doesn't have |

**Hosting options, roughly in order of recommendation for this context:**
- A low-cost VPS (DigitalOcean, Vultr, Linode — often available with student cloud credits worth checking for specifically) gives full control and is genuinely good hands-on DevOps practice for a university context, at the cost of managing the server yourself.
- A PaaS with a generous hobby/free tier (Railway, Render) trades some of that control for a much faster, harder-to-misconfigure path to a working deployment — a reasonable choice if the deadline is tight and the server-administration experience isn't the point of the assignment.
- Shared/cPanel hosting can work if it offers SSH and Composer access, but background queue workers (§9) are harder to keep running persistently without that access — worth confirming before committing to this option.

## 4. Environment Variables

Every value below lives in `.env` on the server, set once during deployment, never committed to git (`09_CODING_STANDARDS.md` §10.4). This is a reference to what needs to exist, not a config file to copy verbatim.

| Variable | Purpose | Production note |
|---|---|---|
| `APP_ENV` | `production` | Never `local` on a real deployment |
| `APP_DEBUG` | `false` | **Critical** — `true` in production leaks stack traces and internal paths in error responses |
| `APP_KEY` | Laravel's encryption key | Generated once via `artisan key:generate`, never regenerated after data exists (it invalidates existing encrypted values and sessions) |
| `APP_URL` | The real production URL | Used in generated links (password reset emails, etc.) |
| `APP_TIMEZONE` | `UTC` | **Deliberately not `Asia/Phnom_Penh`** — `06_API_STANDARDS.md` §3 and `07_UI_DESIGN_SYSTEM.md` §22 both fix UTC as the storage/transport timezone, with local-time conversion happening only in the frontend display layer. Setting the app timezone to local time here would quietly contradict that policy at the framework level. |
| `DB_*` | Database connection | Standard Laravel DB variables |
| `SESSION_DOMAIN` / `SANCTUM_STATEFUL_DOMAINS` | The production frontend's domain | Required for Sanctum's SPA cookie auth to work at all (`06_API_STANDARDS.md` §4) — a mismatch here is the single most common reason SPA auth silently fails after deployment |
| `MAIL_*` | Outbound mail (password reset) | A real SMTP provider, not the `log` driver used locally |
| `QUEUE_CONNECTION` | `database` | Per `09_CODING_STANDARDS.md` §3.12 — no Redis needed at this scale |
| `CACHE_STORE` | `database` | Per `09_CODING_STANDARDS.md` §9.2 |
| `FILESYSTEM_DISK` | `local` or `s3` | See §8 |
| `LOG_CHANNEL` / `LOG_LEVEL` | `daily` / `error` | See §11 |

Any future real payment-provider credentials (a genuine Bakong/ABA merchant API key, if that integration is ever built out) belong here, in `.env` — never in the `payment_providers.config` JSON column, which `05_DATABASE_DESIGN.md` explicitly scoped as non-secret display data only. That boundary was drawn deliberately in the schema design specifically so this question would already be answered by the time it came up.

## 5. Build Process

**Backend:**
```
composer install --no-dev --optimize-autoloader
```
`--no-dev` excludes testing/development-only packages from a production install; `--optimize-autoloader` builds a faster class map instead of resolving autoloading at runtime. Skipping either is a common shortcut that costs real, if modest, performance for no benefit.

**Frontend:**
```
npm ci
npm run build
```
`npm ci` (not `npm install`) installs exactly what's in the lockfile — reproducible, and the correct choice for any environment that isn't a developer's own machine. `npm run build` produces the static, optimized React bundle.

**Laravel optimization, run after every deploy:**
```
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
**The gotcha worth knowing before it causes confusion:** `config:cache` bakes the current `.env` values into a single cached file. If `.env` changes *after* this runs, the change has no effect until `config:cache` runs again — a very common source of "I updated the environment variable and nothing happened" confusion during a first deployment.

**Serving both from one origin:** Nginx serves the React build's static files directly and reverse-proxies any `/api/*` request to PHP-FPM/Laravel. This isn't just the simpler option for a small deployment — it's the technically correct one given `06_API_STANDARDS.md`'s Sanctum SPA cookie authentication, which works cleanly on a single shared origin and requires real additional complexity (careful CORS and cross-site cookie configuration) the moment frontend and API are split across different domains. Keeping them together sidesteps a whole category of problem this project doesn't need to take on.

## 6. Database Migration Strategy

Production migrations run with the force flag Laravel requires outside local environments:
```
php artisan migrate --force
```
Migration order is already fixed by `05_DATABASE_DESIGN.md` §10 — this document doesn't re-sequence it.

**Back up the database before running migrations against real data, every time, no exceptions** (§12) — this is the actual safety net, not `migrate:rollback`. Rolling back a migration that's already had real bookings or payments written against its new columns can be genuinely lossy, not a clean undo. For a small team, the safer practice is thorough testing against a local or staging copy of realistic data *before* touching production, with forward-fixing migrations for anything found wrong afterward, rather than treating rollback as a safety net to lean on after the fact.

Zero-downtime migration strategy (blue-green deploys, etc.) is out of scope here — genuinely unnecessary at this project's scale, and recommending it would be exactly the kind of disproportionate advice this guide is trying not to give.

## 7. Seeder Strategy

Directly inherits the split `05_DATABASE_DESIGN.md` §11 already defined — restated here because getting it wrong in production is a real, avoidable mistake:

- **Required in every environment:** `settings`, `payment_methods`, `payment_providers`, `tax_types`, Spatie roles/permissions, a starter `amenities` list, one Administrator account.
- **Development/demo only:** sample room types, customers, bookings, payments — these populate a realistic-looking dataset locally and must never run against a real operating database, where they'd mix fake records into real business data.

**The fork from §1, made concrete:** if this deployment is purely for demonstration and grading, seed it with the demo/sample dataset too — a system with three empty tables is a weak demo regardless of how correct the underlying code is, and there's no real business data here to protect. If there's any real chance this becomes an actually-operated system later, treat the deployed environment as true production from day one: required seeders only, with the demo dataset kept strictly to local/staging.

## 8. File Storage Configuration

Room images, gallery images, avatars, and the hotel logo (`06_API_STANDARDS.md` §12) go through Laravel's filesystem abstraction, which makes the actual storage backend a configuration choice, not a code choice:

- **`local` disk** — stores files on the same server's disk. Simplest option, zero extra cost, entirely adequate at this project's scale (one property's worth of room photos, not a high-volume user-generated content platform). The real risk: if the server is ever rebuilt without a proper backup, uploaded images are lost with it — which is exactly why the backup strategy (§12) has to include the storage directory, not just the database, whenever this option is used.
- **S3-compatible object storage** (DigitalOcean Spaces, Cloudflare R2 — both have inexpensive or generously-free tiers) — decouples files from the server's own lifecycle entirely. Worth the modest extra setup if the budget and time allow; not required if it doesn't.

**One easy-to-forget step, regardless of which disk is chosen:** `php artisan storage:link` creates the public symlink Laravel needs to actually serve uploaded files. A deployment that skips this has a perfectly working upload flow and permanently broken image URLs — a classic, entirely avoidable first-deployment bug.

## 9. Queue Configuration

`09_CODING_STANDARDS.md` §3.12 already decided the driver: `database`, used for outbound email only (password reset) — nothing on the booking/payment critical path is ever queued. What's new here is keeping it actually running in production.

**Proper approach — a supervised worker.** `php artisan queue:work` needs to run continuously and restart itself if it crashes; that's process supervision, and **Supervisor** is the standard Linux tool for exactly this job on a Laravel deployment — a small config watching the `queue:work` process, restarting it automatically. This is the recommended approach and is genuinely simple to set up, but it is one more piece of server infrastructure to maintain.

**Simpler alternative, reasonable at this scale:** given the queue's only job here is password-reset email — low volume, not time-critical to the second — running `php artisan queue:work --stop-when-empty` on a short cron interval (every minute) is a legitimate simplification that avoids needing Supervisor at all. It's less "proper," but for this specific, low-stakes use case, it's a fair trade of a small amount of latency for a meaningfully simpler deployment.

## 10. Cache Configuration

**Application cache:** `database` driver, per `09_CODING_STANDARDS.md` §9.2 — caching `payment_methods`, `payment_providers`, `tax_types`, `settings`, and `amenities` specifically, invalidated on write. No Redis needed for this project's read volume.

**PHP OPcache — a separate, easy-to-miss production setting.** `opcache.enable=1` in `php.ini` caches compiled PHP bytecode instead of recompiling on every request. This is unrelated to Laravel's own application cache and is often overlooked, but it's a meaningful, essentially free performance improvement for any production PHP deployment — worth confirming explicitly rather than assuming a default hosting configuration already has it on.

## 11. Logging

Production uses the `daily` log channel, not `single` — log files rotate day to day instead of growing into one unbounded file, with Laravel's default 14-day retention being a reasonable starting point at this scale. `LOG_LEVEL` is set to `error` (or `warning`) in production, not `debug` — routine operations shouldn't generate log volume that buries the entries actually worth reading. This is Laravel's own operational logging, distinct from the Spatie Activitylog business-audit trail (`05_DATABASE_DESIGN.md`'s `activity_log` table, discussed in `09_CODING_STANDARDS.md` §3.15) — the two serve different purposes and neither substitutes for the other.

## 12. Backup Strategy

- **Database:** an automated daily `mysqldump`, compressed, stored somewhere other than the same disk it's backing up if at all possible — even a simple sync to a cheap object storage bucket protects against the actual failure mode that matters (losing the whole server, not just a bad query). Many VPS providers also offer a built-in automated snapshot/backup feature as a simpler alternative to rolling this by hand.
- **Files:** if `local` disk storage is used (§8), the `storage/app/public` directory is backed up on the same schedule as the database — an easy thing to forget, since "backup" mentally defaults to "the database" even though uploaded room photos live entirely outside it.
- **Retention:** the last 7 daily backups is a reasonable, appropriately modest policy at this scale — there's no compliance requirement here demanding years of retention.
- **Test the restore at least once, before it's ever actually needed.** A backup that has never been restored isn't a verified backup, it's an assumption — and finding out it doesn't work during an actual emergency is the worst possible time to learn that.

## 13. Basic Monitoring

Scaled to the project, not to enterprise norms — a full observability stack (Datadog, Prometheus + Grafana) would be genuinely disproportionate here.

- **Uptime monitoring:** a free external checker (UptimeRobot's free tier is well-suited to exactly this) pinging the production URL periodically and alerting if it goes down — simple, costs nothing, and catches the most basic failure mode there is.
- **Error visibility:** the `daily` log files (§11) are the baseline. A free-tier error-tracking service (Sentry's free tier) is a reasonable optional upgrade if real-time exception visibility is worth the extra setup — not required at this scale.
- **Disk space, specifically.** The single most likely, most preventable failure mode for a small deployment like this one: MySQL data and log files both grow quietly over time, and a full disk breaks the application in confusing, hard-to-diagnose ways rather than a clean error. A basic disk-space check (even a simple cron-triggered alert at 80% full) is worth more than most other monitoring on this list combined, for the effort it costs.

## 14. Deployment Checklist

- [ ] `.env` configured with production values (§4); `APP_ENV=production`, `APP_DEBUG=false` confirmed specifically
- [ ] Database backed up (§12) before running any migration against it
- [ ] `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build` both completed (§5)
- [ ] `php artisan migrate --force` run; schema matches `05_DATABASE_DESIGN.md` exactly
- [ ] Required seeders run (§7) — demo seeders run only if this deployment is for demonstration, per the fork in §1
- [ ] `php artisan storage:link` run (§8) — an uploaded image actually displays, not just uploads successfully
- [ ] `config:cache` / `route:cache` / `view:cache` run, *after* all `.env` values are final (§5's gotcha)
- [ ] Queue worker running and supervised, or the cron-based alternative scheduled (§9)
- [ ] TLS certificate live and auto-renewing (§3)
- [ ] `SANCTUM_STATEFUL_DOMAINS` matches the real production frontend domain exactly (§4) — test a real login, not just that the page loads

**A minimal CI/CD note, entirely optional:** if time allows, a single GitHub Actions workflow running `vendor/bin/pint --test` and `npm run build` on every push catches formatting and build-breakage before it ever reaches a manual deploy. That's genuinely one file and a few minutes of setup — worth doing if there's room in the schedule, not a requirement this guide is imposing.

## 15. Rollback Strategy

At this scale, the realistic rollback plan is simpler than an automated blue-green setup, and that's the right call, not a compromise:

- **Code:** deploy from git — rolling back application code means checking out the previous commit or tag and re-running the build process (§5) against it.
- **Database:** as stated in §6, `migrate:rollback` is not treated as a safe undo button once real data exists against the new schema — the safer path is a forward-fixing migration that corrects the specific problem, not an attempt to reverse time on a schema that data now depends on.
- **The actual safety net at this scale is the backup (§12),** not a sophisticated automated rollback mechanism — if something goes wrong badly enough that code/migration rollback isn't a clean answer, restoring from the most recent verified backup is the honest, realistic recovery plan for a project of this size.

## 16. Post-Deployment Verification

A concrete smoke test, run every time — not assumed to be fine because the deploy script exited without an error:

- [ ] The production URL loads over HTTPS with a valid certificate
- [ ] Login succeeds for at least one account in each of the three roles
- [ ] A booking can be created end to end — search availability, create, check in, record a payment, check out. This single flow touches more of the system than any other, and is the highest-value smoke test available
- [ ] An uploaded room image actually renders (confirms `storage:link` and file permissions both worked)
- [ ] The queue worker is actually running (`supervisorctl status`, or confirm the cron job executed) — a password-reset request that silently never sends is easy to miss until someone needs it
- [ ] Log files are being written to and rotating as expected, not silently failing or filling the disk
