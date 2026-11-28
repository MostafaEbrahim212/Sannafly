# Sannafly SaaS Development Log

## Phase 0 — Repository Analysis & Branch Setup (2026-11-28)
- **Branch:** Created `feat/saas-multi-tenant` from `main` (`a5fa5ab`); `main` and `single-tenant-edition` remain untouched.
- **Stack Verified:** PHP `^8.3`, Laravel `^13.17`, Inertia `^3.8`, React 19, TypeScript, Tailwind CSS 4, Pest `^4.7`, Larastan `^3.15`, Pint `^1.27`.
- **Key Architectural Decisions:**
  1. Single-database `tenant_id` isolation using `TenantContext` + `TenantScope` + `BelongsToTenant` for full Shared Hosting and VPS compatibility.
  2. Composite unique indexes `(tenant_id, column)` needed on `products.sku`, `categories.slug`, `brands.slug`, `settings.key`, `coupons.code`, `users.email`, `customers.email`, `roles.slug`, and `theme_presets.slug` during Phase 2 so tenants do not collide.
  3. Cache isolation in `SettingsService` (`catalogflow.settings.tenant.{id}`) and storage isolation in `ImageService` (`tenants/{id}/...`).
- **Next:** Begin Phase 1 — Tenancy Foundation (`config/saas.php`, migrations, models, `TenantContext`, `TenantScope`, `BelongsToTenant`, `ResolveTenant`).
