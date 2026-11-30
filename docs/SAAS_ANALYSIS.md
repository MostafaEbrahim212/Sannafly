# Sannafly — SaaS Multi-Tenant Architecture Analysis

## 1. Current Architecture
- **Backend:** PHP `^8.3`, Laravel `^13.17`, Inertia.js `^3.8`, Intervention Image `^4.4`, SimpleXLSX / SimpleXLSXGen.
- **Frontend:** React 19, TypeScript, Tailwind CSS 4, Lucide icons, Vite 8.
- **Quality & Testing:** Pest `^4.7`, PHPUnit `^12.5`, Larastan `^3.15`, Laravel Pint `^1.27`, Vitest `^5.1`.
- **Auth Guards:** Dual-guard separation (`web` for staff/admins, `customer` for storefront buyers).
- **Authorization:** Role-Based Access Control (`roles`, `permissions`, `role_user`, `permission_role`, `CheckPermission` middleware).
- **Middleware Pipeline:** `RequestContextMiddleware`, `SetLocale`, `EnsureUserIsActive`, `HandleInertiaRequests`, `SecurityHeaders`, plus route aliases `permission`, `active`, `demo.guard`.

## 2. Current Feature Inventory (Verified)
- **Catalog & Products:** 5-step Product Wizard, bilingual fields (EN/AR), SKU/barcode, parent/child categories, brands, attributes/options, variations, multi-tier pricing (`PriceType`, `ProductPrice`), image gallery (`ImageService` WebP + thumbnails), `StockMovement` inventory ledger.
- **Storefront & E-Commerce:** Home, Catalog, Product Detail, Cart, Coupons (`CouponRedemption`), Shipping Zones (`ShippingZone`), Guest/Registered Checkout, Customer Portal (`/my-orders`, `/profile`, `/wishlist`, `/account/notifications`), Order Tracking (`/track-order`), Reviews, Inquiries, Printable Catalog/Invoice/Shipping Label (Code 39 SVG barcode).
- **Order State Machine & Payments:** `OrderService::transitionStatus()` with pessimistic DB locking, stock reservation/release, auto-paid offline orders on delivery, and 6 payment drivers (`cod`, `cash`, `bank_transfer`, `wallet_transfer`, `myfatoorah`, `fawry`, `paymob`, `kashier`).
- **Customization & White-Label:** `SettingsService` + `Customizer` + `ThemePreset` JSON import/export + Policies + Dark/Light mode + AR/EN (`RTL`/`LTR`).
- **Commercial Operations:** `/install`, `/demo`, `/demo/presentation`, `/admin/help`, `/admin/help/videos`, System Health, Backups & Restore, Updates, License (`HMAC` offline + remote server), Support Diagnostic Export, `AuditLog` (with DB immutability triggers).

## 3. Current Database Structure & Tenant Classification
- **Tables requiring `tenant_id` scoping (Tenant-Owned):**
  - `users` (nullable `tenant_id` — `NULL` for Platform Super Admins, non-null for Tenant Owners/Staff; plus `is_super_admin` flag)
  - `roles`, `products`, `categories`, `brands`, `attributes`, `attribute_options`, `product_variations`, `product_prices`, `product_images`, `stock_movements`, `price_types`
  - `customers`, `customer_addresses`, `wishlists`, `product_reviews`, `product_inquiries`
  - `orders`, `order_items`, `payments`, `payment_methods`, `coupons`, `coupon_redemptions`, `shipping_zones`
  - `settings`, `theme_presets`, `import_jobs`, `import_errors`, `audit_logs`, `notifications`
- **Global / Platform Tables (Not tenant-scoped or platform-owned):**
  - `tenants`, `tenant_domains`, `plans`, `plan_features`, `subscriptions`, `subscription_histories`, `subscription_payments`, `usage_records`, `platform_settings`
  - `permissions` (global permission catalog shared by tenant roles), `system_backups`, `system_updates`, `license_activations`, `support_exports`, `cache`, `jobs`, `failed_jobs`, `sessions`

## 4. Tenant Isolation Strategy
- **Single Shared Database + `tenant_id` Isolation:** Compatible with both VPS and Shared Hosting (no dynamic `CREATE DATABASE` privileges required).
- **Core Mechanism:**
  - `TenantContext` singleton service holding the resolved `Tenant` (`id`, `slug`, `status`, `plan`).
  - `BelongsToTenant` Eloquent trait registering `TenantScope` (global `WHERE tenant_id = ?`) and `creating` hook auto-stamping `tenant_id`.
  - When `SAAS_MODE=false` (or in standalone mode), existing single-tenant behavior remains intact via default/null-safe fallback so existing tests and deployments stay unbroken.
  - Explicit `withoutTenantScope()` restricted strictly to Super Admin / Platform services & Tenant Resolver.

## 5. Existing Features Preserved
All existing Storefront, Product Wizard, Order State Machine, Customizer, RBAC, Printing/Barcodes, Import/Export, Demo Mode, and Learning Center capabilities are preserved and scoped per tenant.

## 6. Required Modifications
1. Add tenancy tables (`tenants`, `tenant_domains`, `plans`, `plan_features`, `subscriptions`, `subscription_histories`, `subscription_payments`, `usage_records`) and nullable `tenant_id` + indexes on tenant-owned tables.
2. Add `ResolveTenant` middleware + `config/saas.php` (`SAAS_MODE`, `SAAS_PLATFORM_DOMAIN`, `SAAS_DEFAULT_DOMAIN`, `SAAS_ALLOW_CUSTOM_DOMAINS`, `SAAS_TRIAL_DAYS`).
3. Scope `SettingsService` cache key (`catalogflow.settings.tenant.{id}`) and `ImageService` storage paths (`tenants/{tenant_id}/{directory}/`).
4. Scope unique constraints (e.g., `products.sku`, `categories.slug`, `brands.slug`, `coupons.code`, `settings.key`, `customers.email`, `users.email`) per `tenant_id` where appropriate.
5. Build `QuotaService`, `SubscriptionService`, `SuperAdmin` panel (`/super-admin`), Self-Service Onboarding (`/saas/register`), Custom Domain verification, and Tenant Subscription/Team UI.

## 7. Risks & Mitigation Strategies
- **Cross-Tenant Data Leakage / IDOR:** Mitigated by `TenantScope`, route model binding automatically obeying global scopes, and dedicated cross-tenant Pest security tests.
- **Unique Constraint Collisions Across Tenants:** Existing single-column `UNIQUE` indexes (like `products.sku`, `categories.slug`, `settings.key`, `coupons.code`) would block Tenant B from using the same SKU/slug/setting key as Tenant A; mitigated by migrating unique constraints to composite `(tenant_id, column)` indexes.
- **Cache & Storage Leakage:** Mitigated by tenant-prefixed cache keys in `SettingsService` and `tenants/{tenant_id}/...` paths in `ImageService`.
- **Standalone Regression:** Mitigated by keeping `SAAS_MODE` configurable and running the full existing Pest suite after every phase.

## 8. Proposed SaaS Architecture
- **Platform Host (`platform.domain`):** SaaS Landing Page, Pricing, Self-Service Merchant Registration (`/saas/register`), and Super Admin Panel (`/super-admin`).
- **Tenant Hosts (`{slug}.platform.domain` or verified custom domains):** Resolved by `ResolveTenant`, serving isolated Storefront (`/`) and Tenant Admin (`/admin`).
- **Local Development Fallback:** Supports `{slug}.localhost` / `*.127.0.0.1.nip.io` or configurable `SAAS_DEFAULT_DOMAIN` without external DNS.

## 9. Implementation Roadmap
See [SAAS_ROADMAP.md](SAAS_ROADMAP.md) for the phased checklist (Phases 0–10).

## 10. Testing & Deployment Strategy
- Run `php ./vendor/bin/pint --test`, `npx tsc --noEmit`, `npm run build`, and `php artisan test --exclude-group=mysql` after every phase.
- Add dedicated cross-tenant isolation, quota enforcement, subscription lifecycle, onboarding rollback, billing webhook idempotency, and Super Admin authorization tests.
