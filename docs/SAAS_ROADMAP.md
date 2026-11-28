# Sannafly SaaS Transformation Roadmap

## Phase 0 — Repository Analysis & Safety
- [x] Inspect repository architecture, migrations, models, services, middleware, routes, and tests
- [x] Verify Git status and preserve `main` + `single-tenant-edition`
- [x] Create feature branch `feat/saas-multi-tenant`
- [x] Create `docs/SAAS_ANALYSIS.md`, `docs/SAAS_ROADMAP.md`, and `docs/DEVELOPMENT_LOG.md`

## Phase 1 — Tenancy Foundation
- [ ] Add `config/saas.php` (`SAAS_MODE`, `SAAS_PLATFORM_DOMAIN`, `SAAS_DEFAULT_DOMAIN`, `SAAS_ALLOW_CUSTOM_DOMAINS`, `SAAS_TRIAL_DAYS`)
- [ ] Create tenancy migrations (`tenants`, `tenant_domains`, `plans`, `plan_features`, `subscriptions`, `subscription_histories`, `subscription_payments`, `usage_records`)
- [ ] Create Tenant models (`Tenant`, `TenantDomain`, `Plan`, `PlanFeature`, `Subscription`, `SubscriptionHistory`, `SubscriptionPayment`, `UsageRecord`)
- [ ] Implement `TenantContext`, `TenantScope`, `BelongsToTenant`, and `ResolveTenant` middleware
- [ ] Implement tenant-aware authentication checks & suspended/expired tenant handling

## Phase 2 — Existing Modules Tenantization
- [ ] Add `tenant_id` & composite unique indexes to tenant-owned tables
- [ ] Apply `BelongsToTenant` across catalog, orders, customers, coupons, shipping, settings, presets, audit logs, imports
- [ ] Scope `SettingsService` cache keys and `ImageService` storage paths (`tenants/{id}/...`)
- [ ] Scope `CheckPermission` / `Role` / `User` per tenant
- [ ] Add cross-tenant isolation tests

## Phase 3 — Plans, Subscriptions & Quota Enforcement
- [ ] Implement `QuotaService` (products, monthly orders, staff, storage, custom domains)
- [ ] Implement `SubscriptionService` (trials, renewals, expiration, grace periods, upgrades/downgrades, cancellation)
- [ ] Add scheduled Artisan commands (`saas:process-subscriptions`) with idempotency
- [ ] Enforce quotas in backend controllers/services with localized upgrade messages

## Phase 4 — Super Admin Panel (`/super-admin`)
- [ ] Separate `super_admin` middleware/authorization (`is_super_admin`)
- [ ] Super Admin Dashboard (real tenant counts, active/trial/suspended/expired, actual collected subscription revenue)
- [ ] Tenant management CRUD, activate/suspend/archive, plan switching, manual extensions
- [ ] Plan & feature management UI + Billing & Platform settings UI

## Phase 5 — Self-Service Onboarding & SaaS Landing
- [ ] SaaS Landing & Pricing page
- [ ] Transactional merchant registration & store provisioning (`TenantProvisioningService`)
- [ ] Automatic role, settings, and trial initialization with rollback safety

## Phase 6 — Billing & Payment Gateways
- [ ] Modular SaaS subscription billing gateway abstraction (Manual Bank Transfer + Paymob/Fawry/Stripe config)
- [ ] Webhook signature verification, idempotency, and verified-only subscription activation

## Phase 7 — Tenant Dashboard & Team Management
- [ ] Tenant Subscription, Usage & Upgrade UI inside `/admin`
- [ ] Tenant-scoped Staff Invitations & Team Role management

## Phase 8 — Custom Domains & Storefront Isolation
- [ ] Custom domain registration, DNS verification token workflow, primary domain toggle, SSL guidance
- [ ] Full storefront & SEO isolation per resolved tenant

## Phase 9 & 10 — Security Audit, Full Testing & Production Docs
- [ ] Run Pint, Larastan/TypeScript, Vitest, Vite build, and full Pest suite
- [ ] Create `docs/SAAS_SECURITY_AUDIT.md`, `docs/SAAS_ARCHITECTURE.md`, `docs/SAAS_DATABASE.md`, `docs/SAAS_DEPLOYMENT.md`, `docs/SAAS_SETUP.md`, `docs/SAAS_TESTING.md`
