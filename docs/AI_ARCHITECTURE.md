# Sannafly AI Core — Architecture

**Sannafly AI Core** extends the multi-tenant Sannafly Cloud SaaS platform with a provider-independent, tenant-isolated, tool-driven AI ecosystem.

## Core Layers

- **Provider Manager (`App\Services\AI\Providers\AiProviderManager`):** Abstracts OpenAI, Google Gemini, Anthropic Claude, and OpenAI-compatible/Ollama endpoints behind `AiProviderInterface` with encrypted keys, timeouts, retries, cost estimation, and automatic fallback.
- **Tool Registry (`App\Services\AI\Tools\AiToolRegistry`):** Registers 28 scoped, permission-gated tools across `merchant`, `super_admin`, `platform`, `customer`, and `support` scopes.
- **Orchestrator (`App\Services\AI\AiOrchestrator`):** Coordinates input sanitization, SaaS plan quota checks (`AiQuotaService`), conversation memory (`AiConversation` / `AiMessage`), RAG context injection (`AiKnowledgeService`), multi-step tool loops, and audit logging (`AiAuditService`).
- **Approval Engine (`App\Services\AI\AiApprovalService`):** Gates `sensitive` tools behind `AiApprovalRequest` rows with `confirmation_token`, expiration TTL, and `lockForUpdate()` single-use execution.
- **Automation Engine (`App\Services\AI\AiAutomationService` + `ai:run-automations`):** Executes scheduled AI tasks hourly inside tenant or platform context.
