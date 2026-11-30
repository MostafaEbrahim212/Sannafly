# Sannafly AI Ecosystem — Implementation Plan (Phase 0 Audit)

**Date:** 2026-11-30  
**Stack Verified from Codebase:**
- **Backend:** PHP `^8.3`, Laravel `^13.17`, Inertia `^3.8`, MySQL `8.4.3` (prod/test) & SQLite (unit/local)
- **Frontend:** React `^19.3.1`, `@inertiajs/react ^3.11.0`, TypeScript `^7.0.2`, Tailwind CSS `^4.0.0`, `lucide-react ^1.80.0`
- **Testing:** Pest `^4.7`, Vitest `^5.1.2`, Playwright `^1.65.1`, Laravel Pint `^1.27`
- **Tenancy:** Single-database `tenant_id` isolation (`TenantContext`, `TenantResolver`, `ResolveTenant`, `TenantScope`, `BelongsToTenant`)
- **Subscriptions & Quotas:** `Plan`, `PlanFeature`, `Subscription`, `UsageRecord`, `QuotaService`, `SubscriptionService`

---

## Reusable Existing Services Identified
1. `App\Services\ProductService`, `App\Services\InventoryService`, `App\Services\OrderService`, `App\Services\SettingsService`
2. `App\Services\Saas\QuotaService`, `App\Services\Saas\SubscriptionService`
3. `App\Services\Health\SystemHealthService`, `App\Services\SystemLogService`, `App\Services\SupportDiagnosticService`
4. `App\Services\AuditLogger`, `App\Services\RealtimeNotificationService`

---

## Phased Implementation Roadmap

### Phase 1 — Sannafly AI Core (`app/Services/AI/*`, `app/Models/AI/*`)
- **Database Migration:** `ai_providers`, `ai_models`, `ai_agents`, `ai_conversations`, `ai_messages`, `ai_tool_executions`, `ai_usage_records`, `ai_approval_requests`, `ai_knowledge_sources`, `ai_knowledge_chunks`, `ai_automations`, `ai_automation_executions`, `ai_audit_logs`.
- **Provider Abstraction (`AiProviderInterface` + `AiProviderManager`):**
  - Drivers: `openai`, `gemini`, `anthropic`, `openai_compatible` (Ollama/local/custom endpoints).
  - Encrypted `api_key` at rest (`encrypted` cast), never serialized to frontend responses.
  - Connection testing, configurable timeouts, retries, error normalization, token & cost estimation, capability flags (`supports_tools`, `supports_vision`, `supports_streaming`), and automatic fallback provider support.
- **Tool Registry (`AiToolRegistry`, `AiToolInterface`):**
  - Role-gated, schema-validated, tenant-scoped tools with structured JSON output and audit logging.
- **Approval & Execution Engine (`AiApprovalService`):**
  - Read-only (immediate), low-risk write (configurable), and sensitive actions (explicit user confirmation token, preview, expiration, single-use idempotency, re-validated authorization at execution).
- **Conversation & Memory (`AiConversationService`)** + **Usage & SaaS Entitlements (`AiQuotaService`)**.
- **Prompt Injection & Security Guards:** Input size limits, untrusted document isolation, strict tenant context from authenticated session (never AI arguments).

### Phase 2 — Merchant AI Assistant (`/admin/ai/*`)
- Merchant tools: `search_products`, `create_product`, `update_product`, `get_product_details`, `get_low_stock_products`, `analyze_sales`, `analyze_orders`, `search_orders`, `generate_business_report`, `suggest_discount`.
- Full-page Merchant AI Workspace + floating assistant in `AdminLayout.tsx`.

### Phase 3 — Super Admin AI Copilot & Control Center (`/super-admin/ai/*`)
- Super Admin tools: `get_platform_statistics`, `get_platform_revenue`, `search_merchants`, `get_merchant_details`, `get_subscription_statistics`, `get_expiring_subscriptions`, `get_failed_payments`, `get_platform_health`, `analyze_platform_errors`, `generate_platform_report`, plus approval-gated `prepare_merchant_status_change` and `prepare_subscription_change`.
- Control Center tabs/pages: Overview, Providers, Agents, Usage & Billing, Conversations, Knowledge Base, Automation, and Live Copilot.

### Phase 4 — Customer Shopping AI (`/ai/storefront/*`)
- Storefront tools: `search_store_products`, `compare_products`, `get_product_availability`, `get_store_policies`, `get_product_recommendations`.
- Merchant-configurable floating storefront widget in `StorefrontLayout.tsx` (activation toggle, custom name, Arabic/English welcome message, product cards linking to `/products/{slug}`, plan quota enforcement).

### Phase 5 — Support, Marketing, Platform Monitor & Knowledge Base / RAG
- Knowledge Base ingestion, chunking, embedding/keyword hybrid retrieval (`AiKnowledgeService`) with strict tenant isolation (`tenant_id = null` for platform docs, `tenant_id = X` for tenant docs).
- Agents: **AI Customer Support Agent** (`search_knowledge_base`, `create_support_ticket`, `classify_support_issue`, `summarize_support_conversation`), **AI Marketing Assistant**, **AI Platform Monitor** (read-only diagnostics, zero shell/file mutation).

### Phase 6 — AI Automation Engine & Observability
- Scheduled AI tasks (`ai:run-automations` registered in `routes/console.php`), execution logs, failure alerts, and queue jobs (`RunAiAutomationJob`, `IndexAiKnowledgeSourceJob`).

### Phase 7 & 8 — Comprehensive QA, Playwright E2E, Security Verification & Documentation
- Pest feature/security/MySQL tests, Vitest component tests, TypeScript check, Pint, Vite build, Playwright E2E, and complete `docs/AI_*.md` documentation suite + `README.md`.
