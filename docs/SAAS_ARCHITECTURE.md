# Sannafly SaaS Architecture

## Overview
Sannafly uses a **single-database, shared-schema multi-tenant SaaS architecture** (`tenant_id` isolation) compatible with standard Laravel hosting and shared hosting environments.

## Request Lifecycle
1. `ResolveTenant` middleware inspects the incoming HTTP host against:
   - `SAAS_PLATFORM_DOMAIN` subdomains (`{subdomain}.{platform_domain}`)
   - Verified `tenant_domains` / `tenants.custom_domain`
   - `SAAS_DEFAULT_DOMAIN` fallback
2. If `SAAS_MODE=true` and a tenant is suspended or expired, non-exempt routes return `403` with a localized notice.
3. `TenantContext` holds the active `Tenant` for the request, command, or job (`runForTenant()`).
4. `BelongsToTenant` applies `TenantScope` globally to all tenant-owned models.

## Key Modules
- **Tenancy:** `app/Services/Tenancy/TenantContext.php`, `TenantResolver.php`, `app/Http/Middleware/ResolveTenant.php`
- **Subscriptions & Quotas:** `app/Services/Saas/QuotaService.php`, `SubscriptionService.php`, `app/Console/Commands/ProcessSaasSubscriptionsCommand.php`
- **Onboarding & Billing:** `TenantProvisioningService.php`, `SaasBillingService.php`, `SaasOnboardingController.php`, `SaasWebhookController.php`
- **Super Admin (`/super-admin`):** `EnsureSuperAdmin` + `app/Http/Controllers/SuperAdmin/*` + `resources/js/Pages/SuperAdmin/*`
- **Tenant Controls (`/admin`):** `SubscriptionController.php`, `TeamInvitationController.php`, `DomainController.php`
