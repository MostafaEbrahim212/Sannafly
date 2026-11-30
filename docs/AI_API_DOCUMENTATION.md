# Sannafly AI — API & Route Documentation

## Merchant Admin (`/admin/ai`)
- `GET /admin/ai` — Merchant AI Workspace
- `POST /admin/ai/chat` (`throttle:30,1`) — Send message (`message`, `agent_key`, `conversation_id`)
- `GET|PATCH|DELETE /admin/ai/conversations/{conversation}` — Manage conversations
- `POST /admin/ai/approvals/{approval}/approve|reject` — Approve or reject sensitive tool execution
- `POST /admin/ai/knowledge` & `DELETE /admin/ai/knowledge/{source}` — Tenant knowledge base
- `POST /admin/ai/storefront-settings` — Configure storefront assistant

## Super Admin (`/super-admin/ai`)
- `GET /super-admin/ai` — AI Control Center
- `GET /super-admin/ai/copilot` — Super Admin Copilot & Platform Monitor
- `POST /super-admin/ai/providers`, `POST /super-admin/ai/providers/{provider}/test`, `PATCH /super-admin/ai/providers/{provider}/toggle`
- `PATCH /super-admin/ai/agents/{agent}`
- `POST /super-admin/ai/chat` (`throttle:45,1`)
- `POST /super-admin/ai/approvals/{approval}/approve|reject`
- `POST /super-admin/ai/knowledge`, `DELETE /super-admin/ai/knowledge/{source}`
- `POST /super-admin/ai/automations`, `POST /super-admin/ai/automations/{automation}/run`

## Storefront (`/ai/storefront`)
- `GET /ai/storefront/config` — Public tenant-scoped availability & welcome message
- `POST /ai/storefront/chat` (`throttle:20,1`) — Customer shopping & support chat
