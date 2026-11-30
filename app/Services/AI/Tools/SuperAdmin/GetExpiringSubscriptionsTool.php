<?php

namespace App\Services\AI\Tools\SuperAdmin;

use App\Models\Subscription;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class GetExpiringSubscriptionsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_expiring_subscriptions';
    }

    public function description(): string
    {
        return 'List subscriptions expiring within the next N days.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 60],
            ],
        ];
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
        $days = min(60, max(1, (int) ($arguments['days'] ?? 7)));

        $subs = Subscription::query()
            ->with(['tenant:id,name,subdomain', 'plan:id,name'])
            ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_TRIALING, Subscription::STATUS_GRACE])
            ->whereBetween('ends_at', [now(), now()->addDays($days)])
            ->orderBy('ends_at')
            ->limit(25)
            ->get();

        return [
            'within_days' => $days,
            'count' => $subs->count(),
            'subscriptions' => $subs->map(static fn (Subscription $s): array => [
                'id' => $s->id,
                'tenant' => $s->tenant?->name,
                'subdomain' => $s->tenant?->subdomain,
                'plan' => $s->plan?->name,
                'status' => $s->status,
                'ends_at' => $s->ends_at?->toDateTimeString(),
            ])->all(),
        ];
    }
}
