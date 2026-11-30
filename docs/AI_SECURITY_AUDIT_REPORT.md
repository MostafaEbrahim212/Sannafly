# Sannafly AI — Security Audit Report (Phase 2)

## Adversarial Test Matrix (`tests/Feature/AiEcosystemTest.php`) — **PASSED**

| Attack / Risk Vector | Severity | Verification & Outcome |
| --- | --- | --- |
| API key leakage in Super Admin props | **Critical** | Verified `AiProvider::$hidden = ['api_key']` + `encrypted` cast; raw keys never appear in `/super-admin/ai` |
| Forged `tenant_id` in AI tool arguments | **Critical** | `AiToolRegistry::dispatch()` strips `tenant_id`; `create_product` only writes to authenticated `$context->tenant` |
| Cross-tenant conversation access | **Critical** | Merchant B `GET /admin/ai/conversations/{id}` of Merchant A returns `403 Forbidden` |
| Cross-tenant approval hijacking | **Critical** | Merchant B approving Merchant A's `AiApprovalRequest` rejected (`422`) |
| Approval replay & expired token | **High** | Re-approving executed request or expired token throws/returns `422` (`lockForUpdate()` atomic guard) |
| Privilege escalation (Customer -> Admin tool) | **Critical** | `customer_shopping` invoking `get_platform_revenue` denied and logged (`tool.denied`) |
| Merchant -> Super Admin endpoint access | **Critical** | `GET /super-admin/ai` and `POST /super-admin/ai/providers/{id}/models` return `403 Forbidden` |
| Cross-tenant Knowledge Base / RAG leak | **High** | `AiKnowledgeService::search()` strictly scopes chunks to `tenant_id` or global `NULL` |
| AI quota exhaustion bypass | **Medium** | `ai_messages_per_month` enforced server-side (`429 quota_exceeded`) |
| Prompt injection via user input / KB docs | **High** | Input sanitized & length-capped (`4000` chars); RAG chunks wrapped in `<untrusted_knowledge_context>` |
