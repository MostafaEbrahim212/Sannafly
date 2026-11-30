# Sannafly AI — Usage & SaaS Billing Integration

AI entitlements integrate directly into the existing `Plan` and `PlanFeature` tables:

- `ai_assistant_enabled` (`true` / `false`)
- `ai_storefront_assistant` (`true` / `false`)
- `ai_messages_per_month` (`-1` for unlimited, or positive integer)
- `ai_tokens_per_month` (`-1` for unlimited, or positive integer)

Usage is tracked per `(tenant_id, agent_key, period)` in `ai_usage_records` under `DB::transaction()` + `lockForUpdate()` via `AiQuotaService::recordUsage()`. Exceeding limits returns HTTP `429` (`quota_exceeded`) on backend endpoints.
