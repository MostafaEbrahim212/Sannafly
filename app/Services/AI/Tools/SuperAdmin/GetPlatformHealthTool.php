<?php

namespace App\Services\AI\Tools\SuperAdmin;

use App\Models\AI\AiProvider;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;
use App\Services\Health\SystemHealthService;
use Illuminate\Support\Facades\DB;

class GetPlatformHealthTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_platform_health';
    }

    public function description(): string
    {
        return 'Inspect live platform health checks, failed jobs count, and AI provider statuses.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => new \stdClass];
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
        $health = app(SystemHealthService::class)->runAll();
        $failedJobs = DB::table('failed_jobs')->count();
        $providers = AiProvider::query()->get(['id', 'name', 'driver', 'is_active', 'last_health_status', 'last_error'])->toArray();

        return [
            'overall_status' => $health['overall_status'],
            'counts' => $health['counts'],
            'failed_jobs_count' => $failedJobs,
            'ai_providers' => $providers,
        ];
    }
}
