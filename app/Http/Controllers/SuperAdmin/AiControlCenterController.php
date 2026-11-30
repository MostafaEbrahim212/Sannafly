<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\AiProviderException;
use App\Http\Controllers\Controller;
use App\Models\AI\AiAgent;
use App\Models\AI\AiApprovalRequest;
use App\Models\AI\AiAuditLog;
use App\Models\AI\AiAutomation;
use App\Models\AI\AiConversation;
use App\Models\AI\AiKnowledgeSource;
use App\Models\AI\AiModel;
use App\Models\AI\AiProvider;
use App\Models\AI\AiUsageRecord;
use App\Services\AI\AiApprovalService;
use App\Services\AI\AiAutomationService;
use App\Services\AI\AiOrchestrator;
use App\Services\AI\Knowledge\AiKnowledgeService;
use App\Services\AI\Providers\AiProviderManager;
use App\Services\AI\Tools\AiToolRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AiControlCenterController extends Controller
{
    public function __construct(
        private readonly AiProviderManager $providerManager,
        private readonly AiOrchestrator $orchestrator,
        private readonly AiApprovalService $approvals,
        private readonly AiToolRegistry $registry,
        private readonly AiKnowledgeService $knowledge,
        private readonly AiAutomationService $automations,
    ) {}

    public function index(): Response
    {
        $period = now()->format('Y-m');
        $usageStats = AiUsageRecord::query()
            ->where('period', $period)
            ->selectRaw('COALESCE(SUM(requests_count), 0) as total_requests, COALESCE(SUM(failed_count), 0) as failed_requests, COALESCE(SUM(input_tokens + output_tokens), 0) as total_tokens, COALESCE(SUM(estimated_cost), 0) as total_cost')
            ->first();

        return Inertia::render('SuperAdmin/AI/Index', [
            'overview' => [
                'total_requests' => (int) ($usageStats?->total_requests ?? 0),
                'failed_requests' => (int) ($usageStats?->failed_requests ?? 0),
                'total_tokens' => (int) ($usageStats?->total_tokens ?? 0),
                'estimated_cost' => round((float) ($usageStats?->total_cost ?? 0), 4),
                'active_agents' => AiAgent::query()->where('is_active', true)->count(),
                'active_providers' => AiProvider::query()->where('is_active', true)->count(),
            ],
            'providers' => AiProvider::query()->with('models')->orderBy('id')->get(),
            'agents' => AiAgent::query()->with(['provider:id,name,driver', 'fallbackProvider:id,name'])->orderBy('id')->get(),
            'usageByTenant' => AiUsageRecord::query()
                ->with('tenant:id,name,subdomain')
                ->where('period', $period)
                ->orderByDesc('requests_count')
                ->limit(30)
                ->get(),
            'recentConversations' => AiConversation::query()
                ->with(['agent:id,key,name', 'tenant:id,name'])
                ->orderByDesc('last_message_at')
                ->limit(25)
                ->get(),
            'knowledgeSources' => AiKnowledgeSource::query()
                ->whereNull('tenant_id')
                ->orderByDesc('id')
                ->get(),
            'automations' => AiAutomation::query()
                ->with(['agent:id,key,name', 'executions' => fn ($q) => $q->latest()->limit(3)])
                ->orderByDesc('id')
                ->get(),
            'auditLogs' => AiAuditLog::query()->orderByDesc('id')->limit(30)->get(),
            'availableTools' => array_keys($this->registry->all()),
        ]);
    }

    public function copilot(Request $request): Response
    {
        $agents = AiAgent::query()
            ->whereIn('key', ['super_admin_copilot', 'platform_monitor'])
            ->where('is_active', true)
            ->get(['id', 'key', 'name', 'name_ar', 'description', 'description_ar']);

        $conversations = AiConversation::query()
            ->whereNull('tenant_id')
            ->where('user_id', $request->user()?->id)
            ->whereIn('ai_agent_id', $agents->pluck('id'))
            ->orderByDesc('last_message_at')
            ->limit(25)
            ->get(['id', 'ai_agent_id', 'title', 'last_message_at']);

        $activeConversation = $conversations->isNotEmpty()
            ? AiConversation::query()->with('messages')->find((int) $request->query('conversation', $conversations->first()->id))
            : null;

        $pendingApprovals = AiApprovalRequest::query()
            ->whereNull('tenant_id')
            ->where('status', AiApprovalRequest::STATUS_PENDING)
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return Inertia::render('SuperAdmin/AI/Copilot', [
            'agents' => $agents,
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'pendingApprovals' => $pendingApprovals,
        ]);
    }

    public function storeProvider(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:ai_providers,id'],
            'name' => ['required', 'string', 'max:120'],
            'driver' => ['required', Rule::in([AiProvider::DRIVER_OPENAI, AiProvider::DRIVER_GEMINI, AiProvider::DRIVER_ANTHROPIC, AiProvider::DRIVER_OPENAI_COMPATIBLE])],
            'base_url' => ['nullable', 'url', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'default_model' => ['nullable', 'string', 'max:120'],
            'fallback_provider_id' => ['nullable', 'integer', 'exists:ai_providers,id'],
            'timeout_seconds' => ['integer', 'min:5', 'max:120'],
            'max_retries' => ['integer', 'min:0', 'max:5'],
            'is_active' => ['boolean'],
        ]);

        $provider = ! empty($data['id']) ? AiProvider::query()->findOrFail($data['id']) : new AiProvider;
        $provider->fill([
            'name' => $data['name'],
            'slug' => $provider->slug ?: Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            'driver' => $data['driver'],
            'base_url' => $data['base_url'] ?? null,
            'default_model' => $data['default_model'] ?? null,
            'fallback_provider_id' => $data['fallback_provider_id'] ?? null,
            'timeout_seconds' => $data['timeout_seconds'] ?? 45,
            'max_retries' => $data['max_retries'] ?? 2,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        if (! empty($data['api_key'])) {
            $provider->api_key = $data['api_key'];
        }

        $provider->save();

        return back()->with('success', __('AI provider saved.'));
    }

    public function storeModel(Request $request, AiProvider $provider): RedirectResponse
    {
        $data = $request->validate([
            'model_id' => ['required', 'string', 'max:120'],
            'display_name' => ['required', 'string', 'max:120'],
            'input_cost_per_1k' => ['required', 'numeric', 'min:0'],
            'output_cost_per_1k' => ['required', 'numeric', 'min:0'],
            'supports_tools' => ['boolean'],
            'supports_vision' => ['boolean'],
            'supports_streaming' => ['boolean'],
        ]);

        AiModel::query()->updateOrCreate(
            ['ai_provider_id' => $provider->id, 'model_id' => trim($data['model_id'])],
            [
                'display_name' => trim($data['display_name']),
                'input_cost_per_1k' => $data['input_cost_per_1k'],
                'output_cost_per_1k' => $data['output_cost_per_1k'],
                'supports_tools' => (bool) ($data['supports_tools'] ?? true),
                'supports_vision' => (bool) ($data['supports_vision'] ?? false),
                'supports_streaming' => (bool) ($data['supports_streaming'] ?? true),
                'is_active' => true,
            ]
        );

        return back()->with('success', __('AI model pricing saved.'));
    }

    public function destroyModel(AiModel $model): RedirectResponse
    {
        $model->delete();

        return back()->with('success', __('AI model deleted.'));
    }

    public function testProvider(AiProvider $provider): JsonResponse
    {
        $result = $this->providerManager->testProvider($provider);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function toggleProvider(AiProvider $provider): RedirectResponse
    {
        $provider->update(['is_active' => ! $provider->is_active]);

        return back()->with('success', __('AI provider status updated.'));
    }

    public function updateAgent(Request $request, AiAgent $agent): RedirectResponse
    {
        $data = $request->validate([
            'ai_provider_id' => ['nullable', 'integer', 'exists:ai_providers,id'],
            'fallback_provider_id' => ['nullable', 'integer', 'exists:ai_providers,id'],
            'model_id' => ['nullable', 'string', 'max:120'],
            'system_prompt' => ['required', 'string', 'max:8000'],
            'temperature' => ['numeric', 'min:0', 'max:2'],
            'max_tokens' => ['integer', 'min:128', 'max:16384'],
            'allowed_tools' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        $agent->update($data);

        return back()->with('success', __('AI agent updated.'));
    }

    public function chat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'agent_key' => ['nullable', 'string', 'in:super_admin_copilot,platform_monitor'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        $agent = AiAgent::query()
            ->where('key', $data['agent_key'] ?? 'super_admin_copilot')
            ->where('is_active', true)
            ->firstOrFail();

        $conversation = ! empty($data['conversation_id'])
            ? AiConversation::query()->whereNull('tenant_id')->where('user_id', $request->user()?->id)->findOrFail((int) $data['conversation_id'])
            : null;

        try {
            $result = $this->orchestrator->sendMessage(
                agent: $agent,
                userInput: $data['message'],
                conversation: $conversation,
                tenant: null,
                user: $request->user(),
                ipAddress: $request->ip(),
            );

            return response()->json([
                'ok' => true,
                'conversation' => $result['conversation'],
                'user_message' => $result['user_message'],
                'assistant_message' => $result['assistant_message'],
                'tool_events' => $result['tool_events'],
                'approvals' => $result['approvals'],
            ]);
        } catch (AiProviderException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 503);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function approve(Request $request, AiApprovalRequest $approval): JsonResponse
    {
        try {
            $updated = $this->approvals->approveAndExecute($approval, $request->user(), null, $this->registry, $request->ip());

            return response()->json(['ok' => true, 'approval' => $updated]);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function reject(Request $request, AiApprovalRequest $approval): JsonResponse
    {
        try {
            $updated = $this->approvals->reject($approval, $request->user(), null, $request->ip());

            return response()->json(['ok' => true, 'approval' => $updated]);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function storeKnowledge(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'source_type' => ['required', 'in:faq,guide,policy,troubleshooting,document'],
            'locale' => ['required', 'in:en,ar'],
            'content' => ['required', 'string', 'max:30000'],
        ]);

        $source = AiKnowledgeSource::query()->create([
            'tenant_id' => null,
            'title' => $data['title'],
            'source_type' => $data['source_type'],
            'locale' => $data['locale'],
            'content' => $data['content'],
            'is_active' => true,
        ]);

        $this->knowledge->indexSource($source);

        return back()->with('success', __('Platform knowledge source indexed.'));
    }

    public function destroyKnowledge(AiKnowledgeSource $source): RedirectResponse
    {
        abort_if($source->tenant_id !== null, 403);
        $source->delete();

        return back()->with('success', __('Knowledge source deleted.'));
    }

    public function storeAutomation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ai_agent_id' => ['required', 'integer', 'exists:ai_agents,id'],
            'name' => ['required', 'string', 'max:160'],
            'name_ar' => ['nullable', 'string', 'max:160'],
            'prompt' => ['required', 'string', 'max:4000'],
            'schedule_cron' => ['required', 'string', 'max:64'],
        ]);

        AiAutomation::query()->create($data + [
            'is_active' => true,
            'notify_user_id' => $request->user()?->id,
        ]);

        return back()->with('success', __('AI automation created.'));
    }

    public function runAutomation(AiAutomation $automation): RedirectResponse
    {
        $execution = $this->automations->run($automation);

        return back()->with($execution->status === 'completed' ? 'success' : 'error', $execution->status === 'completed' ? __('Automation executed.') : ($execution->error_message ?? __('Automation failed.')));
    }
}
