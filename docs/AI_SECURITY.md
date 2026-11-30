# Sannafly AI — Security Model

1. **Trusted Tenant Context:** `AiToolRegistry::dispatch()` strips any `tenant_id` field from AI-generated tool arguments and enforces `$context->tenant` from the authenticated session/host.
2. **Scope & Permission Enforcement:** Every tool declares `scope()` (`merchant`, `super_admin`, `platform`, `customer`, `support`) and `requiredPermission()`, checked server-side before execution.
3. **Human Approval for Sensitive Actions:** `update_product`, `suggest_discount`, and `prepare_merchant_status_change` create single-use, expiring `AiApprovalRequest` records executed under `DB::transaction()` + `lockForUpdate()`.
4. **Prompt Injection Defense:** User messages and `<untrusted_knowledge_context>` RAG chunks are isolated as untrusted data; no arbitrary SQL or shell execution tools exist.
5. **Secret Protection:** `AiProvider::$hidden = ['api_key']` and `encrypted` Eloquent cast ensure provider keys are never exposed to frontend props or logs.
6. **Rate Limiting:** `throttle:30,1` (Merchant), `throttle:45,1` (Super Admin), `throttle:20,1` (Storefront).
