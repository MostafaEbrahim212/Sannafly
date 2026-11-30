<?php

namespace App\Services\AI\Tools\SuperAdmin;

use App\Models\Order;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class GetPlatformStatisticsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_platform_statistics';
    }

    public function description(): string
    {
        return 'Get overall SaaS platform statistics: active merchants, new registrations this month, subscriptions, total products and orders.';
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
        return [
            'total_merchants' => Tenant::query()->count(),
            'active_merchants' => Tenant::query()->where('status', Tenant::STATUS_ACTIVE)->count(),
            'suspended_merchants' => Tenant::query()->where('status', Tenant::STATUS_SUSPENDED)->count(),
            'registered_this_month' => Tenant::query()
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count(),
            'active_subscriptions' => Subscription::query()->where('status', Subscription::STATUS_ACTIVE)->count(),
            'trialing_subscriptions' => Subscription::query()->where('status', Subscription::STATUS_TRIALING)->count(),
            'total_platform_products' => Product::withoutTenantScope()->count(),
            'total_platform_orders' => Order::withoutTenantScope()->count(),
        ];
    }
}
