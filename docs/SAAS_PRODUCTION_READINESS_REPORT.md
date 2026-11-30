# Sannafly Cloud — Production Readiness, MySQL 8.4 & Infrastructure Audit Report

**Audit Date:** 2026-11-30  
**Repository:** `https://github.com/MostafaEbrahim212/Sannafly`  
**Base Commit Audited:** `cc32b5a` (`main`)

---

## 1. Git & Branch Verification — **VERIFIED**

- `main`: Active SaaS branch, synced with `origin/main` (starting from `cc32b5a`).
- `standalone-original`: Preserved standalone single-tenant edition (`a5fa5ab`), untouched.
- No destructive Git operations, force-pushes, or branch deletions were performed.

---

## 2. MySQL 8.4 Compatibility — **PASSED**

- **Server Verified:** Local MySQL Community Server `8.4.3` (`mysql Ver 8.4.3 for Win64 on x86_64`, `mysqldump Ver 8.4.3`).
- **Isolated Test Database:** `sannafly_testing` (`utf8mb4` / `utf8mb4_unicode_ci`) — user's `sannafly` database was never modified.
- **Full Pest Suite on MySQL 8.4.3:** `php artisan test` (including `--group=mysql`, zero exclusions) — **PASSED** (`236/236` tests, `1,378` assertions, `204.07s`).

---

## 3. Migration Results — **PASSED**

- Executed `php artisan migrate:fresh --force`, `php artisan migrate:rollback --force` (all 19 migrations), and `php artisan migrate --force` against `sannafly_testing` on MySQL 8.4.3.
- **Defect Found & Fixed:** `2026_02_01_000002_add_tenant_id_to_tenant_owned_tables.php` failed on MySQL `migrate:rollback` with `SQLSTATE[42000]: Can't DROP 'notifications_notifications_tenant_id_index_index'` because `dropIndex([$tableName.'_tenant_id_index'])` passed a pre-built index name inside an array. Fixed to `$table->dropIndex(['tenant_id'])`; full 19-migration rollback and re-migration **PASSED**.

---

## 4. Database Integrity — **VERIFIED**

- Verified primary keys, foreign keys, composite unique constraints `(tenant_id, column)` across tenant-owned tables (`products.sku`, `products.slug`, `categories.slug`, `brands.slug`, `settings.key`, `coupons.code`, `users.email`, `customers.email`, `roles.slug`, `theme_presets.slug`), and global uniqueness on `tenant_domains.domain`.
- Verified `PaymentMethod` and `PriceType` auto-bind `tenant_id` via `BelongsToTenant` when created inside `TenantContext::runForTenant()`.

---

## 5. Tenant Data Safety — **VERIFIED**

- `SaasTenantIsolationTest`, `SaasAdversarialEdgeCasesTest`, and live Playwright E2E confirmed strict isolation across `TenantScope`, `BelongsToTenant`, subdomain resolution, customer sessions, storage paths, and settings cache keys.

---

## 6. Concurrency Testing — **PASSED**

- **Defects Found & Fixed:**
  - `QuotaService::assertWithinQuota()` previously lacked a row-level lock on `tenants`, and `ProductController::store`, `UserController::store`, `DomainController::store`, `TeamInvitationController::accept`, and `OrderService::placeOrder` performed quota checks outside a locked transaction.
  - Added `DB::transactionLevel() > 0` `Tenant::lockForUpdate()` inside `QuotaService::assertWithinQuota()`, added `QuotaService::consumeAtomically()`, locked `TenantInvitation` (`lockForUpdate()`) during invitation acceptance, and moved `OrderService::placeOrder` quota enforcement inside `DB::transaction()`.
- **Multi-Process MySQL 8.4 Verification (`php artisan test --group=mysql`):** **PASSED** (`2/2` tests, `9` assertions, `49.28s`):
  - Product stock & coupon over-redemption race prevention under 6 concurrent PHP processes.
  - `max_products` atomic cap (5 concurrent processes at `1/2` -> final count strictly `2`).
  - `max_orders_per_month` atomic cap across multiple products (5 concurrent processes at `0/2` -> final count strictly `2`).
  - Concurrent HMAC-signed payment webhook idempotency (5 concurrent processes -> payment `'paid'`, exactly `1` active subscription).

---

## 7. Queue & Scheduler Results — **VERIFIED**

- **Defects Found & Fixed:**
  - `routes/console.php` did not schedule `saas:process-subscriptions`. Added `Schedule::command('saas:process-subscriptions')->hourly()->withoutOverlapping();`.
  - `ExpireUnpaidOrders` ran without tenant context in SaaS mode. Updated it to iterate per `Tenant` via `TenantContext::runForTenant()` plus an explicit `whereNull('tenant_id')` fallback for legacy/unscoped orders.
- **Executed Commands:**
  - `php artisan schedule:list` — **PASSED** (lists `orders:expire-unpaid` every 5 min and `saas:process-subscriptions` hourly).
  - `php artisan saas:process-subscriptions` (run twice back-to-back) — **PASSED** (idempotent).
  - `php artisan orders:expire-unpaid` — **PASSED**.
- **Production Worker & Scheduler Commands:**
  ```bash
  # Supervisor queue worker
  php artisan queue:work database --sleep=3 --tries=3 --max-time=3600 --backoff=10,60

  # Cron entry (every minute)
  * * * * * cd /var/www/sannafly && php artisan schedule:run >> /dev/null 2>&1
  ```
- *Note:* Continuous background daemon execution under Linux Supervisor/cron is **NOT TESTED** in the local Windows environment.

---

## 8. Backup & Restore Results — **PASSED** (Local MySQL), **NOT TESTED** (External Off-Site Storage)

- Executed UTF-8 `mysqldump --single-transaction --routines --triggers --result-file=... sannafly_testing` (`120,432` bytes).
- Restored into isolated database `sannafly_restore_test` via `mysql -u root sannafly_restore_test < dump.sql` and verified exact row-count parity (`tenants`: `1/1`, `products`: `2/2`, `orders`: `2/2`, `subscription_payments`: `1/1`), then dropped `sannafly_restore_test` and removed the temporary dump file.
- External S3/off-site encrypted backup transport is **NOT TESTED** locally.

---

## 9. Security Findings — **VERIFIED**

- `composer audit --no-interaction`: **0 security vulnerability advisories found**.
- `npm audit --omit=dev`: **0 vulnerabilities found**.
- `bootstrap/app.php`: Added `TRUSTED_PROXIES` support (`$middleware->trustProxies(...)`) so reverse proxies (Nginx/Cloudflare) preserve client IPs for rate limiting and HTTPS scheme detection.
- `.env.example`: Documented `TRUSTED_PROXIES`, `SESSION_SECURE_COOKIE`, and all `SAAS_*` variables (with empty secret placeholders).
- Verified `APP_DEBUG=false` error rendering, CSRF exemptions scoped to `payments/callback/*` and `saas/webhooks/*`, `SecurityHeaders` middleware, and `RateLimiter` on Super Admin login.

---

## 10. Deployment Readiness — **PARTIALLY VERIFIED**

- `php artisan catalog:preflight` executed cleanly against MySQL 8.4.3 (`sannafly_testing`): `APP_KEY` set, `APP_DEBUG=false`, MySQL connection OK (local warnings only for missing `public/storage` symlink, `MAIL_MAILER=log`, and sample products without images).
- Linux Nginx/Supervisor/Certbot deployment itself is **NOT TESTED** on this Windows workstation (see **Section 17** for exact production commands).

---

## 11. Payment Sandbox Readiness — **BLOCKED** (External APIs), **PARTIALLY VERIFIED** (Local Checkout & Webhooks)

- `manual_bank` checkout, HMAC-SHA256 webhook signature verification (`Paymob`, `Stripe`, `Fawry`), and idempotent transaction locking are **VERIFIED**.
- Live outbound API initiation for `Paymob`, `Fawry`, and `Stripe` is **BLOCKED**: no live sandbox merchant credentials are configured in `.env`, and outbound provider-specific SaaS checkout drivers are not yet implemented under `app/Services/Saas/Billing/`.
- **Required Production/Sandbox Variables:** `SAAS_WEBHOOK_SECRET_PAYMOB`, `SAAS_WEBHOOK_SECRET_STRIPE`, `SAAS_WEBHOOK_SECRET_FAWRY` (plus gateway-specific merchant keys for storefront payments).

---

## 12. DNS & SSL Readiness — **BLOCKED** (External Infrastructure), **VERIFIED** (Local/Mocked Logic)

- `TenantDomain` global uniqueness (`Rule::unique('tenant_domains', 'domain')`), `DnsVerifier::hasTxtRecord()`, and local subdomain resolution (`*.localhost`) are **VERIFIED**.
- Real external DNS propagation (wildcard `*.sannafly.com` A/CNAME and tenant TXT records) and automated TLS certificate issuance/renewal (Nginx/Caddy/Certbot/Cloudflare) are **BLOCKED** locally and require a Linux production host with public DNS.

---

## 13. Observability — **VERIFIED**

- Built-in `/up` health endpoint (`bootstrap/app.php`), `ErrorLogger::reportException()`, `RequestContextMiddleware`, `catalog:preflight`, and `failed_jobs` table are present and verified.
- Recommended production alerts: HTTP `/up` uptime monitor, `failed_jobs` count alert, MySQL connection/disk usage alert, and TLS certificate expiration monitor.

---

## 14. Regression Testing — **PASSED**

All checks below ran after the final code edit:

| Check | Command | Result | Details |
| --- | --- | --- | --- |
| Code Style | `php ./vendor/bin/pint --test` | **PASSED** | Zero style violations |
| TypeScript | `npx tsc --noEmit` | **PASSED** | Zero type errors |
| Frontend Tests | `npm test` (from `C:\laragon\www\Sannafly`) | **PASSED** | 2 files, 3/3 tests passed |
| Production Build | `npm run build` | **PASSED** | Built in `2.85s` (2,810 modules) |
| Full Backend + MySQL Suite | `php artisan test` (`DB_DATABASE=sannafly_testing`) | **PASSED** | `236/236` tests, `1,378` assertions (`204.07s`) |
| Live Browser E2E | Playwright `msedge` against `http://127.0.0.1:8000` | **PASSED** | `ok: true`, `pageErrors: []`, `httpErrors: []` |

---

## 15. Fixed Issues

1. `database/migrations/2026_02_01_000002_add_tenant_id_to_tenant_owned_tables.php` — Fixed MySQL `migrate:rollback` `dropIndex(['tenant_id'])` failure.
2. `app/Services/Saas/QuotaService.php` — Added `Tenant::lockForUpdate()` inside `assertWithinQuota()` when in a transaction and added `consumeAtomically()`.
3. `app/Http/Controllers/Admin/ProductController.php`, `UserController.php`, `DomainController.php`, `TeamInvitationController.php` — Wrapped quota-governed creations and invitation acceptance in `consumeAtomically()` (+ `lockForUpdate()` on `TenantInvitation`).
4. `app/Services/OrderService.php` — Moved `assertWithinQuota()` inside `DB::transaction()` so `max_orders_per_month` holds a tenant row lock.
5. `routes/console.php` & `app/Console/Commands/ExpireUnpaidOrders.php` — Scheduled `saas:process-subscriptions` hourly and made `orders:expire-unpaid` tenant-aware with an unscoped fallback.
6. `bootstrap/app.php` & `.env.example` — Added `TRUSTED_PROXIES` middleware support and documented SaaS/proxy/cookie env vars.
7. `tests/Concurrency/MysqlConcurrencyTest.php` — Added multi-process MySQL 8.4 concurrency tests for product quota, monthly order quota, and webhook idempotency.

---

## 16. Remaining Blockers

1. **External Payment Gateway APIs (`Paymob`, `Fawry`, `Stripe`):** Sandbox/production credentials and outbound SaaS checkout drivers required before live card/wallet SaaS billing.
2. **External Wildcard DNS & Automated SSL:** Requires Linux production host, public DNS (`*.platform-domain`), and Nginx/Caddy/Certbot or Cloudflare for SaaS.
3. **Production Mailer & Off-Site Backup Destination:** Configure SMTP/Resend/Mailgun and S3/off-site encrypted backup storage.

---

## 17. Production Deployment Requirements & Commands

- **Runtime:** Linux, PHP `8.3+` (`pdo_mysql`, `mbstring`, `openssl`, `intl`, `bcmath`, `gd`/`imagick`, `xml`, `curl`, `zip`), MySQL `8.4`, Node.js `20+`, Nginx + PHP-FPM + Supervisor + Cron.
- **Deployment Sequence:**
  ```bash
  composer install --no-dev --optimize-autoloader
  npm ci && npm run build
  php artisan migrate --force
  php artisan db:seed --class=SaasPlansSeeder --force
  php artisan storage:link
  php artisan config:cache && php artisan route:cache && php artisan view:cache
  php artisan catalog:preflight
  ```
- **Assessment:** **READY FOR CONTROLLED STAGING / PRE-PRODUCTION LAUNCH** (all core multi-tenant, MySQL 8.4, concurrency, security, backup/restore, and E2E checks **PASSED**; external payment gateway keys and Linux DNS/SSL provisioning remain required before live customer billing).
