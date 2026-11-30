# Sannafly SaaS Deployment Guide

## Environment Variables
```env
SAAS_MODE=true
SAAS_PLATFORM_DOMAIN=yourdomain.com
SAAS_DEFAULT_DOMAIN=
SAAS_ALLOW_CUSTOM_DOMAINS=true
SAAS_TRIAL_DAYS=14
SAAS_GRACE_DAYS=7

SAAS_WEBHOOK_SECRET_STRIPE=
SAAS_WEBHOOK_SECRET_PAYMOB=
SAAS_WEBHOOK_SECRET_FAWRY=
```

## DNS & Web Server
1. Add a wildcard DNS `A` / `CNAME` record for `*.yourdomain.com` pointing to your server IP.
2. Configure Nginx/Apache vhost with `ServerAlias *.yourdomain.com` and wildcard SSL (e.g. Let's Encrypt / Cloudflare).
3. For custom domains, merchants point a `CNAME` to `yourdomain.com`, add the generated DNS `TXT` record for verification, and enable SSL on Cloudflare/proxy.

## Scheduler & Queue
Add Laravel's scheduler cron job:
```cron
* * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
```
Run `php artisan saas:process-subscriptions` daily (or via `routes/console.php`) to transition expired trials, grace periods, and suspensions idempotently.
