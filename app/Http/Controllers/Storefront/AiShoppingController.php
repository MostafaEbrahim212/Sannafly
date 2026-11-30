<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\AiProviderException;
use App\Exceptions\AiQuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\AI\AiAgent;
use App\Models\AI\AiConversation;
use App\Services\AI\AiOrchestrator;
use App\Services\AI\AiQuotaService;
use App\Services\SettingsService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class AiShoppingController extends Controller
{
    public function __construct(
        private readonly AiOrchestrator $orchestrator,
        private readonly AiQuotaService $quotas,
        private readonly TenantContext $tenantContext,
        private readonly SettingsService $settings,
    ) {}

    public function config(): JsonResponse
    {
        $tenant = $this->tenantContext->getTenant();
        $settingEnabled = (bool) $this->settings->get('ai_storefront_enabled', false);
        $planAllowed = $tenant ? $this->quotas->hasFeature($tenant, 'ai_storefront_assistant') : true;

        return response()->json([
            'enabled' => $settingEnabled && $planAllowed && config('ai.enabled', true),
            'assistant_name' => (string) $this->settings->get('ai_storefront_name', 'Sannafly Shopping Assistant'),
            'welcome_message' => app()->getLocale() === 'ar'
                ? (string) $this->settings->get('ai_storefront_welcome_ar', 'أهلاً بك! كيف يمكنني مساعدتك في العثور على المنتج المناسب اليوم؟')
                : (string) $this->settings->get('ai_storefront_welcome_en', 'Hi! How can I help you find the right product today?'),
        ]);
    }

    public function chat(Request $request): JsonResponse
    {
        $tenant = $this->tenantContext->getTenant();
        $settingEnabled = (bool) $this->settings->get('ai_storefront_enabled', false);
        if (! $settingEnabled) {
            return response()->json(['ok' => false, 'error' => __('Storefront AI assistant is disabled.')], 403);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'mode' => ['nullable', 'in:shopping,support'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        $agentKey = ($data['mode'] ?? 'shopping') === 'support' ? 'customer_support' : 'customer_shopping';
        $agent = AiAgent::query()->where('key', $agentKey)->where('is_active', true)->firstOrFail();

        $sessionToken = (string) $request->session()->get('ai_storefront_session', '');
        if ($sessionToken === '') {
            $sessionToken = Str::random(32);
            $request->session()->put('ai_storefront_session', $sessionToken);
        }

        $conversation = null;
        if (! empty($data['conversation_id'])) {
            $conversation = AiConversation::query()
                ->where('tenant_id', $tenant?->id)
                ->where('session_token', $sessionToken)
                ->findOrFail((int) $data['conversation_id']);
        }

        try {
            $result = $this->orchestrator->sendMessage(
                agent: $agent,
                userInput: $data['message'],
                conversation: $conversation,
                tenant: $tenant,
                customer: $request->user('customer'),
                sessionToken: $sessionToken,
                ipAddress: $request->ip(),
            );

            return response()->json([
                'ok' => true,
                'conversation_id' => $result['conversation']->id,
                'assistant_message' => [
                    'id' => $result['assistant_message']->id,
                    'content' => $result['assistant_message']->content,
                    'tool_calls' => $result['assistant_message']->tool_calls,
                ],
            ]);
        } catch (AiQuotaExceededException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage(), 'code' => 'quota_exceeded'], 429);
        } catch (AiProviderException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 503);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }
}
