# Sannafly SaaS Testing Guide

## Automated Test Suites
- **SaaS Tenancy Foundation:** `tests/Feature/SaasTenancyFoundationTest.php`
- **Cross-Tenant Isolation (DB, Cache, Storage, IDOR):** `tests/Feature/SaasTenantIsolationTest.php`
- **Plans, Quotas & Subscription Lifecycle:** `tests/Feature/SaasPlansQuotasAndLifecycleTest.php`
- **Super Admin Panel & RBAC Separation:** `tests/Feature/SaasSuperAdminTest.php`
- **Self-Service Onboarding & Verified Webhooks:** `tests/Feature/SaasOnboardingAndBillingTest.php`
- **Tenant Subscription UI, Invitations & Custom Domains:** `tests/Feature/SaasTenantDashboardAndDomainsTest.php`

## Running All Checks
```sh
php ./vendor/bin/pint --test
npx tsc --noEmit
npm test
npm run build
php artisan test --exclude-group=mysql
```
