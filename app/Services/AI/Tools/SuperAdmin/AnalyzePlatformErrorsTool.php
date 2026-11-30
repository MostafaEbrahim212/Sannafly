<?php

namespace App\Services\AI\Tools\SuperAdmin;

use App\Models\AI\AiAuditLog;
use App\Models\AI\AiUsageRecord;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;
use App\Services\SystemLogService;

class AnalyzePlatformErrorsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'analyze_platform_errors';
    }

    public function description(): string
    {
        return 'Summarize recent application errors, AI provider failures, and failed AI requests.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 30],
            ],
        ];
    }

    public function scope(): string
    {
        return 'platform';
    }

    public function riskLevel(): string
    {
        return self::RISK_READ;
    }

    public function requiredPermission(): ?string
    {
        return null;
    }

    public function execute(array $arguments, AiToolContext $context): array
    {
        $limit = min(30, max(1, (int) ($arguments['limit'] ?? 15)));
        $recentLogs = app(SystemLogService::class)->tail(max(10, $limit));
        $aiFailures = AiAuditLog::query()
            ->whereIn('event', ['orchestrator.failed', 'tool.denied', 'approval.failed'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'agent_key', 'event', 'details', 'created_at'])
            ->toArray();

        $failedUsage = AiUsageRecord::query()
            ->where('period', now()->format('Y-m'))
            ->where('failed_count', '>', 0)
            ->get(['agent_key', 'provider_slug', 'failed_count', 'requests_count'])
            ->toArray();

        return [
            'recent_log_lines_count' => count($recentLogs),
            'recent_log_excerpt' => array_slice($recentLogs, 0, 10),
            'ai_failure_events' => $aiFailures,
            'ai_failed_usage_by_agent' => $failedUsage,
        ];
    }
}
