<?php

namespace App\Services\AI\Tools\SuperAdmin;

use App\Models\SubscriptionPayment;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;
use Illuminate\Support\Facades\DB;

class GetPlatformRevenueTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_platform_revenue';
    }

    public function description(): string
    {
        return 'Get SaaS platform subscription revenue metrics distinguishing paid, pending, failed payments, and revenue by plan.';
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
        $days = min(365, max(1, (int) ($arguments['days'] ?? 30)));
        $since = now()->subDays($days);

        $paidTotal = (float) SubscriptionPayment::query()->where('status', 'paid')->where('created_at', '>=', $since)->sum('amount');
        $pendingTotal = (float) SubscriptionPayment::query()->where('status', 'pending')->where('created_at', '>=', $since)->sum('amount');
        $failedCount = SubscriptionPayment::query()->where('status', 'failed')->where('created_at', '>=', $since)->count();
        $paidCount = SubscriptionPayment::query()->where('status', 'paid')->where('created_at', '>=', $since)->count();

        $byPlan = SubscriptionPayment::query()
            ->join('plans', 'plans.id', '=', 'subscription_payments.plan_id')
            ->where('subscription_payments.status', 'paid')
            ->where('subscription_payments.created_at', '>=', $since)
            ->groupBy('plans.id', 'plans.name')
            ->select('plans.name as plan', DB::raw('SUM(subscription_payments.amount) as revenue'), DB::raw('COUNT(*) as payments'))
            ->orderByDesc('revenue')
            ->get()
            ->toArray();

        return [
            'period_days' => $days,
            'paid_subscription_revenue' => round($paidTotal, 2),
            'pending_payments_amount' => round($pendingTotal, 2),
            'successful_payments_count' => $paidCount,
            'failed_payments_count' => $failedCount,
            'revenue_by_plan' => $byPlan,
        ];
    }
}
