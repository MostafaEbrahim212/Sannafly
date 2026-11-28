# Sannafly SaaS Database Schema

## Global SaaS Tables (No `tenant_id`)
- `plans`: `slug`, `name`, `name_ar`, `monthly_price`, `yearly_price`, `currency`, `trial_days`, `is_active`, `sort_order`
- `plan_features`: `plan_id`, `key` (`max_products`, `max_orders_per_month`, `max_staff`, `max_custom_domains`, `custom_domains`, `analytics`), `value`
- `tenants`: `name`, `slug`, `subdomain` (unique), `custom_domain` (unique nullable), `owner_user_id`, `plan_id`, `status`, `timezone`, `currency`, `locale`, `trial_ends_at`, `subscription_ends_at`, `suspended_at`, `archived_at`
- `tenant_domains`: `tenant_id`, `domain` (unique), `is_primary`, `is_verified`, `verification_token`, `verified_at`
- `subscriptions`: `tenant_id`, `plan_id`, `status`, `billing_cycle`, `starts_at`, `trial_ends_at`, `ends_at`, `grace_ends_at`, `cancelled_at`
- `subscription_histories`: audit log of plan/status transitions
- `subscription_payments`: `tenant_id`, `subscription_id`, `plan_id`, `gateway`, `transaction_reference`, `amount`, `currency`, `status`, `paid_at`, `payload`
- `usage_records`: cached/recorded periodic usage metrics per tenant
- `tenant_invitations`: `tenant_id`, `email`, `role_id`, `token`, `invited_by`, `expires_at`, `accepted_at`

## Tenant-Owned Tables (`tenant_id` + Composite Unique Indexes)
29 existing store tables (`users`, `products`, `categories`, `brands`, `attributes`, `attribute_options`, `product_variations`, `product_prices`, `product_images`, `stock_movements`, `price_types`, `customers`, `customer_addresses`, `wishlists`, `product_reviews`, `product_inquiries`, `orders`, `order_items`, `payments`, `payment_methods`, `coupons`, `coupon_redemptions`, `shipping_zones`, `settings`, `theme_presets`, `import_jobs`, `roles`, `audit_logs`, and `tenant_invitations`).
