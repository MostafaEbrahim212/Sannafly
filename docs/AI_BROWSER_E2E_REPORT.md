# Sannafly AI — Real Browser E2E Report (Phase 2)

**Target:** Live PHP `8.4.12` server on `http://127.0.0.1:8088` backed by **MySQL `8.4.3` (`sannafly_testing`)**  
**Browser:** Playwright `msedge` (headless)

## Flows Executed & Verified (**PASSED**)
1. **Super Admin AI Control Center (`/super-admin/ai`):**
   - Logged in as Super Admin, created `E2E OpenAI Provider`, configured custom model pricing (`gpt-4o-e2e`), inspected Agents, Usage & Billing, Conversations, indexed `E2E Platform Guide` in Knowledge Base, and created `E2E Daily Check` automation.
2. **Super Admin AI Copilot & Mobile/RTL (`/super-admin/ai/copilot`):**
   - Verified desktop (`1440x900`) and mobile (`390x844`) layouts, switched to Arabic (`/locale/ar`) and verified `html[dir="rtl"]`, then switched back to English.
3. **Merchant A AI Workspace & Storefront AI (`e2e-ai-alpha.localhost:8088`):**
   - Logged in as Merchant A, opened `/admin/ai`, indexed `Alpha Secret Return Policy` in Store Knowledge Base, enabled Storefront AI, and verified the floating Storefront AI Widget opened on `/catalog` with `Shopping` and `Support` mode toggles.
4. **Merchant B Cross-Tenant Isolation (`e2e-ai-beta.localhost:8088`):**
   - Logged in as Merchant B, opened `/admin/ai` -> Store Knowledge Base, confirmed `Alpha Secret Return Policy` is **not** visible.

## Observed Browser Telemetry
```json
{
  "ok": true,
  "pageErrors": [],
  "httpErrors": [],
  "consoleErrors": []
}
```
*(Note: Live LLM chat replies inside the browser require configuring a real provider API key; provider/model/KB/automation persistence and storefront widget rendering ran against live MySQL `8.4.3`.)*
