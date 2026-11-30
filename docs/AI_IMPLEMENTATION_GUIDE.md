# Sannafly AI Ecosystem — Implementation Guide

## Database Schema (`2026_02_10_000001_create_ai_ecosystem_tables.php`)
- `ai_providers`, `ai_models`, `ai_agents`
- `ai_conversations`, `ai_messages`, `ai_tool_executions`
- `ai_usage_records`, `ai_approval_requests`
- `ai_knowledge_sources`, `ai_knowledge_chunks`
- `ai_automations`, `ai_automation_executions`, `ai_audit_logs`

## Setup & Seeding
```bash
php artisan migrate --force
php artisan db:seed --class=AiEcosystemSeeder --force
```

## Frontend Entry Points
- **Merchant Workspace:** `/admin/ai` ([Index.tsx](file:///c:/laragon/www/catalogflow/resources/js/Pages/Admin/AI/Index.tsx))
- **Super Admin Control Center:** `/super-admin/ai` ([Index.tsx](file:///c:/laragon/www/catalogflow/resources/js/Pages/SuperAdmin/AI/Index.tsx))
- **Super Admin AI Copilot:** `/super-admin/ai/copilot` ([Copilot.tsx](file:///c:/laragon/www/catalogflow/resources/js/Pages/SuperAdmin/AI/Copilot.tsx))
- **Customer Storefront Widget:** Embedded in `StorefrontLayout.tsx` via `StorefrontAIWidget.tsx`
