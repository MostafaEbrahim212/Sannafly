# Sannafly Cloud — Full SaaS Audit, E2E Testing & Remediation Report

**Audit Date:** 2026-11-30  
**Repository:** `https://github.com/MostafaEbrahim212/Sannafly`  
**Branch Structure Verified:**  
- `main` — Primary Sannafly Cloud Multi-Tenant SaaS application  
- `standalone-original` — Preserved standalone single-tenant edition (`a5fa5ab`)

---

## 1. Executive Summary

A full-stack code audit, security review, automated test execution, and live Playwright browser end-to-end verification were performed on **Sannafly Cloud (`main`)**.

- **Git Alignment:** **VERIFIED** (`main` is the active SaaS branch; `standalone-original` preserves the original standalone application at `a5fa5ab`).
- **Automated Verification (`--exclude-group=mysql`):** **PASSED** — 234 Pest tests (1,369 assertions), 3 Vitest frontend tests (2 files), TypeScript typecheck (`tsc --noEmit`), Laravel Pint (`pint --test`), and Vite production build all passed after the final code changes.
- **Live Browser E2E (Playwright `msedge`):** **PASSED** — Verified platform landing, `AR/EN` localization & `RTL/LTR` switching, Super Admin authentication and management consoles, self-service merchant registration (`/saas/register` + signed handoff), tenant onboarding, product creation, storefront catalog isolation, and mobile viewport (`390x844`) rendering.
- **Remediation:** 5 security, concurrency, and multi-tenant isolation defects discovered during the audit were fixed in-place with regression tests added.
- **External Integrations (Live Gateways & Real DNS/SSL):** **BLOCKED / PARTIALLY VERIFIED** due to absence of live merchant sandbox keys (`Paymob`, `Fawry`, `Stripe` outbound initiation) and external DNS/TLS infrastructure in the local environment.

---

## 2. Verified Features

| Area | Feature | Status | Evidence |
| --- | --- | --- | --- |
| Git & Branches | `main` (SaaS) & `standalone-original` (`a5fa5ab`) separation | **VERIFIED** | Branch & commit history inspection |
| Tenancy Core | `TenantContext`, `TenantResolver`, `ResolveTenant`, `TenantScope`, `BelongsToTenant` | **VERIFIED** | Automated feature & isolation tests |
| Tenant Onboarding | Self-service `/saas/register` + signed `/saas/handoff/{user}` cross-subdomain login | **VERIFIED** | Live Playwright E2E + Feature tests |
| Tenant Isolation | Cross-tenant model scoping, subdomain routing, and per-tenant `slug`/`sku` uniqueness | **VERIFIED** | `SaasTenantIsolationTest` + Playwright |
| Super Admin | Platform login, Dashboard, Tenants, Plans (+ Plan Edit), Billing, Settings, Logout | **VERIFIED** | Live Playwright E2E + Feature tests |
| Super Admin Security | `RateLimiter` brute-force protection on Super Admin login (5 attempts / 60s per email+IP) | **VERIFIED** | `SaasAdversarialEdgeCasesTest` |
| Quota Enforcement | Live-query `QuotaService::assertWithinQuota()` (cache-bypassed) for products, orders, staff, domains | **VERIFIED** | `SaasAdversarialEdgeCasesTest` |
| Subscriptions & Lifecycle | Plan trials, upgrades/downgrades, suspension, reactivation, grace periods, cancellation | **VERIFIED** | Pest feature test suite |
| Billing & Webhooks | `manual_bank` checkout + HMAC-SHA256 webhook signature verification + idempotency | **VERIFIED** | Pest feature test suite |
| Storefront & Merchant Admin | Catalog, product creation, storefront isolation, `AR/EN` + `RTL/LTR`, mobile viewport | **VERIFIED** | Live Playwright E2E + Vitest |
| Queued Notifications | `OrderStatusNotification` tenant-aware tracking URL (`custom_domain` or `{subdomain}.{platform_domain}`) | **VERIFIED** | Code fix + Pest suite |
| Custom Domains | Verification logic and plan quota enforcement | **PARTIALLY VERIFIED** | Verified via mocked `DnsVerifier`; real external DNS/SSL **BLOCKED** |
| External Payment Gateways | `Paymob`, `Fawry`, `Stripe` live outbound API calls | **BLOCKED** | No live sandbox API credentials configured in local `.env` |

---

## 3. Failed Features

All 5 functional/security defects identified during the initial audit (listed in **Section 4** and **Section 10**) were remediated and re-verified. Zero unresolved `FAILED` tests remain in the executed test suites.

---

## 4. Security Findings

1. **Quota Bypass via 60-Second Cache (`QuotaService`) — FIXED & VERIFIED**
   - *Finding:* `QuotaService::assertWithinQuota()` previously read from the 60-second cached usage snapshot, allowing rapid concurrent/sequential requests within the cache window to exceed plan limits.
   - *Remediation:* Extracted uncached `liveUsage()` in `app/Services/Saas/QuotaService.php` and switched `assertWithinQuota()` to query live counts directly.
2. **Hardcoded Fallback Super Admin Password in `DatabaseSeeder` — FIXED & VERIFIED**
   - *Finding:* `database/seeders/DatabaseSeeder.php` contained a hardcoded fallback password for seeding the Platform Super Admin when environment variables were unset.
   - *Remediation:* Removed the hardcoded fallback password; the Super Admin seeder now executes only when both `SAAS_SUPER_ADMIN_EMAIL` and `SAAS_SUPER_ADMIN_PASSWORD` are explicitly provided.
3. **Missing Brute-Force Rate Limiting on Super Admin Login — FIXED & VERIFIED**
   - *Finding:* `app/Http/Controllers/SuperAdmin/AuthController.php` lacked login throttling.
   - *Remediation:* Added `RateLimiter` enforcement (5 attempts per 60 seconds per email + IP key) with regression coverage in `SaasAdversarialEdgeCasesTest`.
4. **Cross-Tenant Product `slug`/`sku` Unique Validation Collision — FIXED & VERIFIED**
   - *Finding:* `ProductController::validateProduct()` validated `slug` and `sku` uniqueness globally across `products` instead of scoping to `tenant_id`, blocking Tenant B from using a `slug` or `sku` already used by Tenant A.
   - *Remediation:* Scoped `Rule::unique('products', ...)` to `tenant_id` when a tenant context is active, with regression coverage in `SaasTenantIsolationTest`.
5. **Cross-Tenant Notification URL Leakage (`OrderStatusNotification`) — FIXED & VERIFIED**
   - *Finding:* Queued `OrderStatusNotification` emails could build tracking URLs using the default app URL rather than the tenant's domain.
   - *Remediation:* Resolved the tenant's `custom_domain` or `{subdomain}.{platform_domain}` when `saas.mode` is enabled.

---

## 5. Tenant Isolation Results

- **Status:** **PASSED**
- **Automated Coverage:** `tests/Feature/SaasTenantIsolationTest.php` (2 tests, 19 assertions) and `tests/Feature/SaasAdversarialEdgeCasesTest.php` verified:
  - Cross-tenant model queries are isolated via `TenantScope` and `BelongsToTenant`.
  - Different tenants (`alpha-sku` and `beta-sku`) can independently create products with identical `sku` (`SAME-SKU-99`) and `slug` (`same-item`).
  - Cross-tenant access attempts to admin/storefront resources are denied.
- **Live Browser Coverage:** Tenant Alpha created `E2E Watch 336685` on its subdomain; Tenant Beta's `/catalog` rendered 0 occurrences of Tenant Alpha's product.

---

## 6. Functional Testing

- **Status:** **PASSED**
- **Live Playwright E2E (`msedge` against `php artisan serve`):**
  - Platform Landing (`/`), `AR/EN` toggle (`dir="rtl"` / `dir="ltr"`).
  - Super Admin login, Dashboard, Tenants, Plans (including Edit Plan modal), Billing, Settings, and Logout.
  - Self-service merchant registration for two independent tenants (`alpha` and `beta`) via `/saas/register` -> signed `/saas/handoff/{user}` -> `{sub}.localhost:8000/admin/setup`.
  - Merchant `/admin/subscription`, `/admin/domains`, `/admin/team/invitations`, product creation, and storefront `/catalog`.
  - Zero uncaught `pageErrors` and zero unexpected `httpErrors` (two expected `409 Conflict` console entries from `Inertia::location` cross-subdomain redirects).

---

## 7. Subscription & Billing Results

- **Status:** **PASSED** (for local/mocked flows), **BLOCKED** (for live external gateway APIs)
- Subscription creation, trial lifecycle, plan limits, upgrades/downgrades, suspension/reactivation, `manual_bank` checkout, and HMAC-SHA256 webhook signature verification + idempotency all **PASSED** in the Pest suite.
- Live external API initiation for `Paymob`, `Fawry`, and `Stripe` is **BLOCKED** without sandbox merchant credentials.

---

## 8. UI/UX Findings

- **Status:** **PASSED**
- Verified desktop and mobile (`390x844`) responsive rendering in Playwright.
- Verified `AR/EN` language switching and `RTL/LTR` (`dir="rtl"` / `dir="ltr"`) layout transitions.
- Vitest accessibility & component tests (`StorefrontComponents.test.tsx`, `i18n.test.ts`) **PASSED** (3/3 tests).

---

## 9. Performance Findings

- **Status:** **PASSED** (within local test tolerances)
- Vite production build completed cleanly in `1.99s` (`2810` modules transformed).
- Full Pest suite (`--exclude-group=mysql`, 234 tests / 1,369 assertions) completed in `34.96s`.
- Switching `QuotaService::assertWithinQuota()` to uncached `liveUsage()` trades a single `COUNT` query on quota-checked mutations for strict concurrency/quota correctness.

---

## 10. Fixes Implemented

| File | Fix Summary |
| --- | --- |
| `app/Services/Saas/QuotaService.php` | Added uncached `liveUsage()` and switched `assertWithinQuota()` to use it |
| `database/seeders/DatabaseSeeder.php` | Removed hardcoded Super Admin fallback password; require explicit env vars |
| `app/Http/Controllers/SuperAdmin/AuthController.php` | Added `RateLimiter` brute-force lockout (5 attempts / 60s per email+IP) |
| `app/Notifications/OrderStatusNotification.php` | Resolved tenant `custom_domain` / `{subdomain}.{platform_domain}` in SaaS mode |
| `app/Http/Controllers/Admin/ProductController.php` | Scoped `slug` and `sku` unique validation rules to `tenant_id` |

---

## 11. Regression Tests

- `tests/Feature/SaasAdversarialEdgeCasesTest.php` — Added/verified regression tests for uncached `QuotaService` enforcement and Super Admin login `RateLimiter` lockout.
- `tests/Feature/SaasTenantIsolationTest.php` — Added/verified regression test confirming two tenants can independently create products with the same `sku` and `slug`.

---

## 12. Test Execution Results

All checks below were executed after the final code edit:

| Check | Command | Result | Details |
| --- | --- | --- | --- |
| Code Style | `php ./vendor/bin/pint --test` | **PASSED** | Zero style violations |
| TypeScript | `npx tsc --noEmit` | **PASSED** | Zero type errors |
| Frontend Tests | `npm test` (from `C:\laragon\www\Sannafly`) | **PASSED** | 2 files, 3/3 tests passed |
| Frontend Build | `npm run build` | **PASSED** | Built in `1.99s` (2,810 modules) |
| Backend Tests | `php artisan test --exclude-group=mysql` | **PASSED** | 234/234 tests passed, 1,369 assertions (`34.96s`) |
| Browser E2E | Playwright `msedge` E2E script | **PASSED** | Full platform, Super Admin, 2-tenant & storefront flow |

---

## 13. Blocked Tests

- **Live Payment Gateway Transactions (`Paymob`, `Fawry`, `Stripe`):** **BLOCKED** — No live sandbox credentials configured in `.env`.
- **External DNS Propagation & SSL Provisioning:** **BLOCKED** — Requires live public domain/DNS/TLS infrastructure; DNS verification is covered via mocked `DnsVerifier` in automated tests.
- **MySQL-Specific Test Group (`--group=mysql`):** **NOT TESTED** in the `--exclude-group=mysql` SQLite/local run.

---

## 14. Remaining Risks

1. **External Gateway Credentials & Live Webhooks:** Live checkout redirects and provider-signed callbacks for `Paymob`, `Fawry`, and `Stripe` must be smoke-tested in a staging environment with sandbox keys before accepting real payments.
2. **Custom Domain DNS & TLS Automation:** Real-world CNAME/TXT propagation and reverse-proxy SSL issuance (Nginx/Caddy/Cloudflare) must be validated on the target production host.
3. **Production Queue & Scheduler:** Ensure `queue:work` and `schedule:run` are supervised in production so queued `OrderStatusNotification` emails and subscription lifecycle jobs execute reliably.

---

## 15. Production Readiness Assessment

**Assessment:** **READY FOR STAGING / PRE-PRODUCTION** (with external payment gateway & DNS/SSL smoke tests required prior to live customer billing).

Core multi-tenant isolation, authentication, Super Admin controls, quota enforcement, subscription lifecycle, `AR/EN` + `RTL/LTR` UI, and regression test coverage are **VERIFIED** and **PASSED**.
