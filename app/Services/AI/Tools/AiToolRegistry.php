<?php

namespace App\Services\AI\Tools;

use App\Models\AI\AiToolExecution;
use App\Services\AI\AiApprovalService;
use App\Services\AI\AiAuditService;
use Throwable;

class AiToolRegistry
{
    /** @var array<string, AiToolInterface> */
    private array $tools = [];

    public function __construct(
        private readonly AiApprovalService $approvals,
        private readonly AiAuditService $audit,
    ) {}

    public function register(AiToolInterface $tool): void
    {
        $this->tools[$tool->name()] = $tool;
    }

    public function get(string $name): ?AiToolInterface
    {
        return $this->tools[$name] ?? null;
    }

    /**
     * @return array<string, AiToolInterface>
     */
    public function all(): array
    {
        return $this->tools;
    }

    /**
     * Return tool definitions authorized for the given context.
     *
     * @return array<int, array<string, mixed>>
     */
    public function definitionsForContext(AiToolContext $context): array
    {
        $allowed = $context->agent->allowed_tools ?? [];
        $definitions = [];

        foreach ($this->tools as $tool) {
            if ($allowed !== [] && ! in_array($tool->name(), $allowed, true)) {
                continue;
            }
            if (! $this->isAuthorized($tool, $context)) {
                continue;
            }

            $definitions[] = [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'parameters' => $tool->parameters(),
            ];
        }

        return $definitions;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function dispatch(string $name, array $arguments, AiToolContext $context, ?int $messageId = null): array
    {
        $started = microtime(true);
        $tool = $this->get($name);

        // Security: strip any forged tenant_id supplied by AI arguments
        unset($arguments['tenant_id']);

        if (! $tool || ($context->agent->allowed_tools !== null && $context->agent->allowed_tools !== [] && ! in_array($name, $context->agent->allowed_tools, true)) || ! $this->isAuthorized($tool, $context)) {
            $this->recordExecution($context, $messageId, $name, $arguments, ['error' => 'Unauthorized tool invocation'], 'denied', $started, 'Unauthorized tool invocation');
            $this->audit->log('tool.denied', $context->tenant, $context->user, $context->agent->key, ['tool' => $name], $context->ipAddress);

            return ['ok' => false, 'error' => "Tool [{$name}] is not authorized in this context."];
        }

        if ($tool->riskLevel() === AiToolInterface::RISK_SENSITIVE) {
            $approval = $this->approvals->createRequest(
                $tool,
                $arguments,
                $context,
                $this->humanTitleFor($name, $arguments),
                $tool->description()
            );

            $result = [
                'ok' => true,
                'requires_approval' => true,
                'approval_id' => $approval->id,
                'confirmation_token' => $approval->confirmation_token,
                'action_title' => $approval->action_title,
                'expires_at' => $approval->expires_at->toIso8601String(),
                'message' => 'This sensitive action requires explicit human confirmation before execution.',
            ];

            $this->recordExecution($context, $messageId, $name, $arguments, $result, 'pending_approval', $started);

            return $result;
        }

        try {
            $result = $tool->execute($arguments, $context);
            $this->recordExecution($context, $messageId, $name, $arguments, $result, 'success', $started);

            return ['ok' => true, 'data' => $result];
        } catch (Throwable $e) {
            $this->recordExecution($context, $messageId, $name, $arguments, ['error' => $e->getMessage()], 'failed', $started, $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function isAuthorized(AiToolInterface $tool, AiToolContext $context): bool
    {
        $scope = $tool->scope();

        if (in_array($scope, ['super_admin', 'platform'], true)) {
            return $context->user !== null && $context->user->isPlatformSuperAdmin();
        }

        if ($scope === 'merchant') {
            if ($context->user === null || $context->tenant === null) {
                return false;
            }
            if ($context->user->tenant_id !== $context->tenant->id && ! $context->user->isPlatformSuperAdmin()) {
                return false;
            }
            if ($tool->requiredPermission() && ! $context->user->isPlatformSuperAdmin() && ! $context->user->hasPermission($tool->requiredPermission())) {
                return false;
            }

            return true;
        }

        if (in_array($scope, ['customer', 'support'], true)) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $result
     */
    private function recordExecution(
        AiToolContext $context,
        ?int $messageId,
        string $toolName,
        array $arguments,
        array $result,
        string $status,
        float $started,
        ?string $error = null,
    ): void {
        AiToolExecution::query()->create([
            'tenant_id' => $context->tenant?->id,
            'ai_conversation_id' => $context->conversation?->id,
            'ai_message_id' => $messageId,
            'user_id' => $context->user?->id,
            'agent_key' => $context->agent->key,
            'tool_name' => $toolName,
            'arguments' => $arguments,
            'result' => $result,
            'status' => $status,
            'execution_time_ms' => (int) round((microtime(true) - $started) * 1000),
            'error_message' => $error,
        ]);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function humanTitleFor(string $toolName, array $arguments): string
    {
        return match ($toolName) {
            'suggest_discount', 'apply_discount' => 'Apply discount / coupon changes',
            'prepare_merchant_status_change' => 'Change merchant status: '.($arguments['status'] ?? 'update'),
            'prepare_subscription_change' => 'Change merchant subscription plan',
            default => "Execute {$toolName}",
        };
    }
}
