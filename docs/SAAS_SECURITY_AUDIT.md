# Sannafly SaaS Security Audit

## 1. Tenant Data Isolation
- **Global Scope + Auto-Assignment:** 28 tenant-owned Eloquent models use `App\Models\Concerns\BelongsToTenant` and `App\Models\Scopes\TenantScope`, automatically scoping `SELECT`, `UPDATE`, and `DELETE` queries to `TenantContext::getTenantId()` and setting `tenant_id` on `creating`.
- **Database Constraints:** All 29 tenant-owned tables include `tenant_id` foreign keys (`cascadeOnDelete()`) and composite unique indexes `(tenant_id, sku)`, `(tenant_id, slug)`, `(tenant_id, code)`, `(tenant_id, order_number)`, `(tenant_id, key)`, and `(tenant_id, email)`.
- **Cross-Tenant IDOR Protection:** Verified by `tests/Feature/SaasTenantIsolationTest.php` and `ResolveTenant` middleware (blocks tenant-bound users from logging into or accessing another tenant's subdomain/domain with `403`).

## 2. Authentication & Authorization
- **Platform Super Admin Separation:** `EnsureSuperAdmin` (`super_admin` middleware alias) requires `users.is_super_admin === true` and `status === 'active'`. Tenant owners/staff (`is_super_admin = false`) receive `403` on all `/super-admin*` routes (verified in `SaasSuperAdminTest`).
- **Tenant-Scoped Staff Uniqueness:** `UserController::store` and `UserController::update` scope `Rule::unique('users', 'email')` to the active `tenant_id`.

## 3. Quota & Plan Enforcement
- **Backend Enforcement:** `QuotaService::assertWithinQuota()` runs server-side in `ProductController::store`, `UserController::store`, `OrderService::placeOrder`, `TeamInvitationController::store`/`accept`, and `DomainController::store`. Frontend limits are informational only.

## 4. Billing & Webhook Integrity
- **HMAC-SHA256 Verification:** `SaasBillingService::verifyWebhookSignature()` checks signatures with `hash_equals()`. Forged or missing signatures return `403` without activating subscriptions (`SaasOnboardingAndBillingTest`).
- **Idempotency & Row Locking:** `handleVerifiedWebhook()` and `SuperAdmin\BillingController::approve()` lock payment rows with `lockForUpdate()` inside `DB::transaction()` and no-op if already `paid`.

## 5. Storage & Cache Isolation
- **Cache:** `SettingsService::cacheKey()` and `QuotaService::currentUsage()` include `tenant_id`.
- **Storage:** `ImageService` prefixes uploads with `tenants/{tenant_id}/...` and blocks deleting paths outside the active tenant prefix.
