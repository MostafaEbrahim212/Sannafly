<?php

namespace App\Services\AI\Tools\Merchant;

use App\Models\Order;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class AnalyzeOrdersTool implements AiToolInterface
{
    public function name(): string
    {
        return 'analyze_orders';
    }

    public function description(): string
    {
        return 'Summarize merchant order counts by status and identify pending/delayed orders.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 365],
            ],
        ];
    }

    public function scope(): string
    {
        return 'merchant';
    }

    public function riskLevel(): string
    {
        return self::RISK_READ;
    }

    public function requiredPermission(): ?string
    {
        return 'orders.view';
    }

    public function execute(array $arguments, AiToolContext $context): array
    {
        $tenantId = $context->tenant?->id;
        $days = min(365, max(1, (int) ($arguments['days'] ?? 30)));
        $since = now()->subDays($days);

        $byStatus = Order::withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', $since)
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as total')
            ->pluck('total', 'status')
            ->toArray();

        $delayedPending = Order::withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'processing'])
            ->where('created_at', '<=', now()->subHours(48))
            ->count();

        return [
            'period_days' => $days,
            'by_status' => $byStatus,
            'delayed_over_48h' => $delayedPending,
        ];
    }
}
