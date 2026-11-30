<?php

namespace App\Services\AI;

use App\Models\AI\AiAutomation;
use App\Models\AI\AiAutomationExecution;
use App\Services\Tenancy\TenantContext;
use Throwable;

class AiAutomationService
{
    public function __construct(
        private readonly AiOrchestrator $orchestrator,
        private readonly TenantContext $tenantContext,
    ) {}

    public function run(AiAutomation $automation): AiAutomationExecution
    {
        $started = microtime(true);
        $execution = AiAutomationExecution::query()->create([
            'ai_automation_id' => $automation->id,
            'tenant_id' => $automation->tenant_id,
            'status' => 'running',
        ]);

        try {
            $agent = $automation->agent()->firstOrFail();
            $tenant = $automation->tenant;

            $runner = fn (): array => $this->orchestrator->sendMessage(
                agent: $agent,
                userInput: $automation->prompt,
                tenant: $tenant,
                user: $automation->notifyUser,
            );

            $result = $tenant
                ? $this->tenantContext->runForTenant($tenant, $runner)
                : $runner();

            $execution->update([
                'status' => 'completed',
                'summary' => mb_substr($result['assistant_message']->content, 0, 1000),
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            ]);

            $automation->update([
                'last_run_at' => now(),
                'next_run_at' => now()->addDay(),
            ]);
        } catch (Throwable $e) {
            $execution->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            ]);
        }

        return $execution->fresh();
    }
}
