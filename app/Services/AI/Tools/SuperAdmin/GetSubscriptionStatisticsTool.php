<?php

namespace App\Services\AI\Tools\SuperAdmin;

use App\Models\Subscription;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class GetSubscriptionStatisticsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_subscription_statistics';
    }

    public function description(): string
    {
        return 'Analyze SaaS subscription distribution by status and cancellation rate.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => new \stdClass];
    }

    public function scope(): string
    {
        return 'super_admin';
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
        $byStatus = Subscription::query()
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as total')
            ->pluck('total', 'status')
            ->toArray();

        $total = array_sum($byStatus);
        $cancelled = (int) ($byStatus[Subscription::STATUS_CANCELLED] ?? 0);

        return [
            'total_subscriptions' => $total,
            'by_status' => $byStatus,
            'cancellation_rate_percent' => $total > 0 ? round(($cancelled / $total) * 100, 2) : 0.0,
        ];
    }
}
