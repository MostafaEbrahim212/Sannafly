# Sannafly SaaS — Current State Audit Report

## 1. Current Git State & Branch Alignment
- **Active Branch:** `main` (`origin/main` synced)
- **Preserved Standalone Branch:** `standalone-original` (created at `a5fa5ab`, matching `single-tenant-edition` `a5fa5ab`, pushed to `origin/standalone-original`)
- **Working Tree:** Clean (no discarded user changes; no destructive resets).

## 2. Branches & Commit Hashes
| Branch | Commit Hash | Purpose |
| :--- | :--- | :--- |
| `main` | `2e9a6aa` (+ current audit fixes) | Primary Multi-Tenant SaaS application |
| `standalone-original` | `a5fa5ab` | Preserved original standalone application |
| `single-tenant-edition` | `a5fa5ab` | Existing standalone preservation branch |

## 3. Verification of Standalone Preservation
- **Verified:** `standalone-original` and `single-tenant-edition` both point to `a5fa5ab` (`fix(videos): release session lock, cap open-ended 206 chunks to 2MB, and add resume UI`), containing the intact standalone single-tenant codebase prior to SaaS migrations (`2026_02_01_*`).

## 4. Actual SaaS Implementation Status
- **Verified Implemented:**
  - **Tenancy:** `config/saas.php`, `TenantContext`, `TenantResolver`, `ResolveTenant`, `TenantScope`, `BelongsToTenant`, 29 tenant-owned tables with `tenant_id` + composite unique indexes, 28 tenant-scoped models.
  - **Onboarding & Provisioning:** `TenantProvisioningService` (atomic DB transaction creating tenant, domain, RBAC roles/permissions, 90+ default settings, 5 price types, payment methods, shipping zones, theme presets, starter categories/brands/coupon, 0 products), `/saas/pricing`, `/saas/register`, `/saas/handoff/{user}`, `/admin/setup`.
  - **Plans, Quotas & Lifecycle:** `Plan`, `PlanFeature`, `Subscription`, `SubscriptionHistory`, `SubscriptionPayment`, `UsageRecord`, `SaasPlansSeeder`, `QuotaService`, `SubscriptionService`, `saas:process-subscriptions`.
  - **Super Admin (`/super-admin`):** Isolated auth (`/super-admin/login`, `/super-admin/logout`), `EnsureSuperAdmin`, Dashboard, Tenants CRUD/lifecycle, Plans CRUD/limits editor, Billing approval/rejection, Platform & Landing customization.
  - **Tenant SaaS Controls (`/admin`):** `/admin/subscription`, `/admin/domains` (DNS TXT verification via `DnsVerifier`, primary toggle), `/admin/team/invitations` + `/saas/invitations/{token}`.

## 5. Findings & Fixes Applied During This Audit
- **[High — Fixed]** **Customer Cross-Tenant Session Leakage (`ResolveTenant`):** `ResolveTenant` previously logged out mismatched `web` admin sessions across tenants, but did not check `Auth::guard('customer')`. Updated `ResolveTenant` to invalidate mismatched `customer` sessions as well.
- **[High — Fixed]** **Global Customer Email Uniqueness (`CustomerAuthController::register`):** Validation used `'unique:customers,email'` instead of scoping to `tenant_id`. Updated to `Rule::unique('customers', 'email')->when($tenant !== null, ...)`, allowing independent customer accounts per store.
- **[High — Fixed]** **Product Import Quota Bypass & Storage Scope (`ImportExportController::import`):** Bulk product import previously skipped `QuotaService::assertWithinQuota($tenant, 'max_products')` and stored files in `imports/` instead of `tenants/{id}/imports/`. Fixed both and enforced tenant path prefix checks.
- **[Medium — Verified Limitation]** **External Payment Gateways (Paymob / Stripe / Fawry):** `SaasBillingService` implements `manual_bank` checkout creation and HMAC-SHA256 webhook verification (`SaasWebhookController`), while live outbound API initiation for Paymob/Stripe/Fawry requires configuring real merchant keys (`SAAS_WEBHOOK_SECRET_*`) and gateway checkout drivers.
- **[Medium — Unverified / Deferred]** **Queued Notifications (`OrderStatusNotification implements ShouldQueue`):** Uses `QUEUE_CONNECTION=database` in `.env`; synchronous in test runs (`QUEUE_CONNECTION=sync`). Production queue workers should serialize/restore `TenantContext` explicitly if mail templates read tenant settings asynchronously.
- **[Low — Verified Limitation]** **MySQL-Specific Migration Tests (`--exclude-group=mysql`):** Pest suite runs against SQLite `:memory:` when `--exclude-group=mysql` is passed; MySQL 8 triggers/constraints are verified via `php artisan migrate:fresh --seed` against local MySQL.

## 6. Test Execution Results (Post-Fix)
- `php ./vendor/bin/pint --test` — **Passed**
- `npx tsc --noEmit` — **Passed**
- `npm test` (Vitest) — **Passed** (2 files, 3/3 tests)
- `npm run build` (Vite) — **Passed**
- `php artisan test --exclude-group=mysql` (Pest) — **Passed** (full suite including `SaasTenancyFoundationTest`, `SaasTenantIsolationTest`, `SaasPlansQuotasAndLifecycleTest`, `SaasSuperAdminTest`, `SaasOnboardingAndBillingTest`, `SaasTenantDashboardAndDomainsTest`, `SaasRoutesAndLinksAuditTest`, and `SaasAdversarialEdgeCasesTest`).
