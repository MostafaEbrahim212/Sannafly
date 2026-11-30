<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AiProviderException;
use App\Exceptions\AiQuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\AI\AiAgent;
use App\Models\AI\AiApprovalRequest;
use App\Models\AI\AiConversation;
use App\Models\AI\AiKnowledgeSource;
use App\Services\AI\AiApprovalService;
use App\Services\AI\AiOrchestrator;
use App\Services\AI\AiQuotaService;
use App\Services\AI\Knowledge\AiKnowledgeService;
use App\Services\AI\Tools\AiToolRegistry;
use App\Services\SettingsService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AiAssistantController extends Controller
{
    public function __construct(
        private readonly AiOrchestrator $orchestrator,
        private readonly AiQuotaService $quotas,
        private readonly AiApprovalService $approvals,
        private readonly AiToolRegistry $registry,
        private readonly AiKnowledgeService $knowledge,
        private readonly TenantContext $tenantContext,
    ) {}

    public function index(Request $request, SettingsService $settings): Response
    {
        $tenant = $this->tenantContext->getTenant();
        $user = $request->user();

        $agents = AiAgent::query()
            ->whereIn('key', ['merchant_assistant', 'marketing_assistant'])
            ->where('is_active', true)
            ->get(['id', 'key', 'name', 'name_ar', 'description', 'description_ar']);

        $conversations = AiConversation::query()
            ->where('tenant_id', $tenant?->id)
            ->where('user_id', $user?->id)
            ->whereIn('ai_agent_id', $agents->pluck('id'))
            ->where('is_archived', false)
            ->orderByDesc('last_message_at')
            ->limit(30)
            ->get(['id', 'ai_agent_id', 'title', 'last_message_at', 'created_at']);

        $activeConversation = null;
        if ($conversations->isNotEmpty()) {
            $selectedId = (int) $request->query('conversation', $conversations->first()->id);
            $activeConversation = AiConversation::query()
                ->where('tenant_id', $tenant?->id)
                ->where('user_id', $user?->id)
                ->with('messages')
                ->find($selectedId);
        }

        $pendingApprovals = AiApprovalRequest::query()
            ->where('tenant_id', $tenant?->id)
            ->where('status', AiApprovalRequest::STATUS_PENDING)
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $knowledgeSources = AiKnowledgeSource::query()
            ->where('tenant_id', $tenant?->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get(['id', 'title', 'source_type', 'locale', 'status', 'chunks_count', 'indexed_at']);

        return Inertia::render('Admin/AI/Index', [
            'agents' => $agents,
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'pendingApprovals' => $pendingApprovals,
            'knowledgeSources' => $knowledgeSources,
            'usage' => $tenant ? $this->quotas->tenantMonthlySummary($tenant) : null,
            'storefrontAi' => [
                'enabled' => (bool) $settings->get('ai_storefront_enabled', false),
                'name' => (string) $settings->get('ai_storefront_name', 'Sannafly Shopping Assistant'),
                'welcome_en' => (string) $settings->get('ai_storefront_welcome_en', 'Hi! How can I help you find the right product today?'),
                'welcome_ar' => (string) $settings->get('ai_storefront_welcome_ar', 'أهلاً بك! كيف يمكنني مساعدتك في العثور على المنتج المناسب اليوم؟'),
            ],
        ]);
    }

    public function chat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'agent_key' => ['nullable', 'string', 'in:merchant_assistant,marketing_assistant'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        $tenant = $this->tenantContext->getTenant();
        $user = $request->user();
        $agent = AiAgent::query()
            ->where('key', $data['agent_key'] ?? 'merchant_assistant')
            ->where('is_active', true)
            ->firstOrFail();

        $conversation = null;
        if (! empty($data['conversation_id'])) {
            $conversation = AiConversation::query()
                ->where('tenant_id', $tenant?->id)
                ->where('user_id', $user?->id)
                ->findOrFail((int) $data['conversation_id']);
        }

        try {
            $result = $this->orchestrator->sendMessage(
                agent: $agent,
                userInput: $data['message'],
                conversation: $conversation,
                tenant: $tenant,
                user: $user,
                ipAddress: $request->ip(),
            );

            return response()->json([
                'ok' => true,
                'conversation' => $result['conversation'],
                'user_message' => $result['user_message'],
                'assistant_message' => $result['assistant_message'],
                'tool_events' => $result['tool_events'],
                'approvals' => $result['approvals'],
                'usage' => $tenant ? $this->quotas->tenantMonthlySummary($tenant) : null,
            ]);
        } catch (AiQuotaExceededException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage(), 'code' => 'quota_exceeded'], 429);
        } catch (AiProviderException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage(), 'code' => 'provider_error'], 503);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function stream(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'agent_key' => ['nullable', 'string', 'in:merchant_assistant,marketing_assistant'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        $tenant = $this->tenantContext->getTenant();
        $user = $request->user();
        $agent = AiAgent::query()
            ->where('key', $data['agent_key'] ?? 'merchant_assistant')
            ->where('is_active', true)
            ->firstOrFail();

        $conversation = ! empty($data['conversation_id'])
            ? AiConversation::query()->where('tenant_id', $tenant?->id)->where('user_id', $user?->id)->findOrFail((int) $data['conversation_id'])
            : null;

        return response()->stream(function () use ($agent, $data, $conversation, $tenant, $user, $request): void {
            $emit = static function (string $event, array $payload): void {
                echo "event: {$event}\n";
                echo 'data: '.json_encode($payload, JSON_UNESCAPED_UNICODE)."\n\n";
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                @flush();
            };

            try {
                $result = $this->orchestrator->sendMessage(
                    agent: $agent,
                    userInput: $data['message'],
                    conversation: $conversation,
                    tenant: $tenant,
                    user: $user,
                    ipAddress: $request->ip(),
                );

                $text = (string) $result['assistant_message']->content;
                $chunks = preg_split('/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
                foreach (array_chunk($chunks, 6) as $group) {
                    $emit('delta', ['text' => implode('', $group)]);
                }

                $emit('done', [
                    'ok' => true,
                    'conversation' => $result['conversation'],
                    'user_message' => $result['user_message'],
                    'assistant_message' => $result['assistant_message'],
                    'tool_events' => $result['tool_events'],
                    'approvals' => $result['approvals'],
                    'usage' => $tenant ? $this->quotas->tenantMonthlySummary($tenant) : null,
                ]);
            } catch (Throwable $e) {
                $emit('error', ['ok' => false, 'error' => $e->getMessage()]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function showConversation(Request $request, AiConversation $conversation): JsonResponse
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if($conversation->tenant_id !== $tenant?->id || $conversation->user_id !== $request->user()?->id, 403);

        return response()->json([
            'conversation' => $conversation->load('messages'),
        ]);
    }

    public function updateConversation(Request $request, AiConversation $conversation): JsonResponse
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if($conversation->tenant_id !== $tenant?->id || $conversation->user_id !== $request->user()?->id, 403);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'is_archived' => ['sometimes', 'boolean'],
        ]);

        $conversation->update($data);

        return response()->json(['ok' => true, 'conversation' => $conversation->fresh()]);
    }

    public function destroyConversation(Request $request, AiConversation $conversation): JsonResponse
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if($conversation->tenant_id !== $tenant?->id || $conversation->user_id !== $request->user()?->id, 403);

        $conversation->delete();

        return response()->json(['ok' => true]);
    }

    public function approve(Request $request, AiApprovalRequest $approval): JsonResponse
    {
        $tenant = $this->tenantContext->getTenant();
        try {
            $updated = $this->approvals->approveAndExecute($approval, $request->user(), $tenant, $this->registry, $request->ip());

            return response()->json(['ok' => true, 'approval' => $updated]);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function reject(Request $request, AiApprovalRequest $approval): JsonResponse
    {
        $tenant = $this->tenantContext->getTenant();
        try {
            $updated = $this->approvals->reject($approval, $request->user(), $tenant, $request->ip());

            return response()->json(['ok' => true, 'approval' => $updated]);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function storeKnowledge(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->getTenant();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'source_type' => ['required', 'in:faq,guide,policy,troubleshooting,document'],
            'locale' => ['required', 'in:en,ar'],
            'content' => ['required', 'string', 'max:20000'],
        ]);

        $source = AiKnowledgeSource::query()->create([
            'tenant_id' => $tenant?->id,
            'title' => $data['title'],
            'source_type' => $data['source_type'],
            'locale' => $data['locale'],
            'content' => $data['content'],
            'is_active' => true,
        ]);

        $this->knowledge->indexSource($source);

        return back()->with('success', __('Knowledge source added and indexed.'));
    }

    public function destroyKnowledge(AiKnowledgeSource $source): RedirectResponse
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if($source->tenant_id !== $tenant?->id, 403);
        $source->delete();

        return back()->with('success', __('Knowledge source deleted.'));
    }

    public function updateStorefrontSettings(Request $request, SettingsService $settings): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'name' => ['required', 'string', 'max:120'],
            'welcome_en' => ['required', 'string', 'max:400'],
            'welcome_ar' => ['required', 'string', 'max:400'],
        ]);

        $settings->set('ai_storefront_enabled', $data['enabled'] ? '1' : '0');
        $settings->set('ai_storefront_name', $data['name']);
        $settings->set('ai_storefront_welcome_en', $data['welcome_en']);
        $settings->set('ai_storefront_welcome_ar', $data['welcome_ar']);

        return back()->with('success', __('Storefront AI settings updated.'));
    }
}
