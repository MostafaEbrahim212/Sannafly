<?php

namespace App\Services\AI;

use App\Models\AI\AiAgent;
use App\Models\AI\AiApprovalRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;
use App\Services\AI\Tools\AiToolRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AiApprovalService
{
    public function __construct(
        private readonly AiAuditService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $arguments
     */
    public function createRequest(
        AiToolInterface $tool,
        array $arguments,
        AiToolContext $context,
        string $title,
        string $description,
    ): AiApprovalRequest {
        $ttl = max(5, (int) config('ai.approval_ttl_minutes', 30));

        $approval = AiApprovalRequest::query()->create([
            'tenant_id' => $context->tenant?->id,
            'user_id' => $context->user?->id,
            'ai_conversation_id' => $context->conversation?->id,
            'agent_key' => $context->agent->key,
            'tool_name' => $tool->name(),
            'action_title' => $title,
            'action_description' => $description,
            'arguments' => $arguments,
            'status' => AiApprovalRequest::STATUS_PENDING,
            'confirmation_token' => Str::random(48),
            'expires_at' => now()->addMinutes($ttl),
        ]);

        $this->audit->log(
            'approval.requested',
            $context->tenant,
            $context->user,
            $context->agent->key,
            ['approval_id' => $approval->id, 'tool' => $tool->name()],
            $context->ipAddress
        );

        return $approval;
    }

    public function approveAndExecute(
        AiApprovalRequest $approval,
        User $actor,
        ?Tenant $currentTenant,
        AiToolRegistry $registry,
        ?string $ipAddress = null,
    ): AiApprovalRequest {
        return DB::transaction(function () use ($approval, $actor, $currentTenant, $registry, $ipAddress): AiApprovalRequest {
            $locked = AiApprovalRequest::query()->whereKey($approval->id)->lockForUpdate()->firstOrFail();

            if ($locked->tenant_id !== $currentTenant?->id) {
                throw new RuntimeException('Cross-tenant approval execution denied.');
            }

            if ($locked->user_id !== null && $locked->user_id !== $actor->id && ! $actor->isPlatformSuperAdmin()) {
                throw new RuntimeException('You are not authorized to approve this AI action.');
            }

            if ($locked->status !== AiApprovalRequest::STATUS_PENDING) {
                throw new RuntimeException("Approval request is already [{$locked->status}] and cannot be re-executed.");
            }

            if ($locked->isExpired()) {
                $locked->update(['status' => AiApprovalRequest::STATUS_EXPIRED]);
                throw new RuntimeException('Approval request has expired.');
            }

            $agent = AiAgent::query()->where('key', $locked->agent_key)->firstOrFail();
            $tool = $registry->get($locked->tool_name);
            if (! $tool) {
                throw new RuntimeException("Tool [{$locked->tool_name}] is not registered.");
            }

            if ($tool->requiredPermission() && ! $actor->isPlatformSuperAdmin() && ! $actor->hasPermission($tool->requiredPermission())) {
                throw new RuntimeException('Missing permission to execute approved action.');
            }

            if ($tool->scope() === 'super_admin' && ! $actor->isPlatformSuperAdmin()) {
                throw new RuntimeException('Super Admin authorization required.');
            }

            $context = new AiToolContext(
                agent: $agent,
                tenant: $currentTenant,
                user: $actor,
                ipAddress: $ipAddress,
            );

            try {
                $result = $tool->execute($locked->arguments ?? [], $context);
                $locked->update([
                    'status' => AiApprovalRequest::STATUS_EXECUTED,
                    'decided_at' => now(),
                    'decided_by' => $actor->id,
                    'execution_result' => $result,
                ]);

                $this->audit->log('approval.executed', $currentTenant, $actor, $agent->key, [
                    'approval_id' => $locked->id,
                    'tool' => $tool->name(),
                ], $ipAddress);
            } catch (Throwable $e) {
                $locked->update([
                    'status' => AiApprovalRequest::STATUS_FAILED,
                    'decided_at' => now(),
                    'decided_by' => $actor->id,
                    'error_message' => $e->getMessage(),
                ]);

                $this->audit->log('approval.failed', $currentTenant, $actor, $agent->key, [
                    'approval_id' => $locked->id,
                    'tool' => $tool->name(),
                    'error' => $e->getMessage(),
                ], $ipAddress);

                throw $e;
            }

            return $locked->fresh();
        });
    }

    public function reject(AiApprovalRequest $approval, User $actor, ?Tenant $currentTenant, ?string $ipAddress = null): AiApprovalRequest
    {
        return DB::transaction(function () use ($approval, $actor, $currentTenant, $ipAddress): AiApprovalRequest {
            $locked = AiApprovalRequest::query()->whereKey($approval->id)->lockForUpdate()->firstOrFail();

            if ($locked->tenant_id !== $currentTenant?->id) {
                throw new RuntimeException('Cross-tenant approval rejection denied.');
            }

            if ($locked->status !== AiApprovalRequest::STATUS_PENDING) {
                throw new RuntimeException("Approval request is already [{$locked->status}].");
            }

            $locked->update([
                'status' => AiApprovalRequest::STATUS_REJECTED,
                'decided_at' => now(),
                'decided_by' => $actor->id,
            ]);

            $this->audit->log('approval.rejected', $currentTenant, $actor, $locked->agent_key, [
                'approval_id' => $locked->id,
                'tool' => $locked->tool_name,
            ], $ipAddress);

            return $locked->fresh();
        });
    }
}
