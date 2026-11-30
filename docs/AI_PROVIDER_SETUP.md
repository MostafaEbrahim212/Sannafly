# Sannafly AI — Provider Setup

Configure providers in **Super Admin > AI Control Center (`/super-admin/ai`)** or via environment variables in `.env`:

```env
AI_ENABLED=true
AI_DEFAULT_TIMEOUT=45
AI_DEFAULT_MAX_RETRIES=2

# Optional environment fallbacks (DB-stored keys in ai_providers are encrypted at rest)
OPENAI_BASE_URL=https://api.openai.com/v1
OPENAI_API_KEY=
OPENAI_MODEL=gpt-4o-mini

GEMINI_BASE_URL=https://generativelanguage.googleapis.com/v1beta
GEMINI_API_KEY=
GEMINI_MODEL=gemini-2.0-flash

ANTHROPIC_BASE_URL=https://api.anthropic.com/v1
ANTHROPIC_API_KEY=
ANTHROPIC_MODEL=claude-3-5-sonnet-latest

AI_LOCAL_BASE_URL=http://127.0.0.1:11434/v1
AI_LOCAL_API_KEY=
AI_LOCAL_MODEL=llama3.1
```

- Provider API keys stored in `ai_providers.api_key` use Laravel's `encrypted` cast and are hidden from API/Inertia responses (`$hidden = ['api_key']`).
- Use **Test** in `/super-admin/ai` (`POST /super-admin/ai/providers/{provider}/test`) to verify live connectivity.
