<?php

namespace App\Services\AI\Tools\SuperAdmin;

use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;
use App\Services\Saas\QuotaService;

class GetMerchantDetailsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_merchant_details';
    }

    public function description(): string
    {
        return 'Get detailed merchant metrics, quota usage, subscription status, and order volume.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'required' => ['merchant_id'],
            'properties' => [
                'merchant_id' => ['type' => 'integer'],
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
        $tenant = Tenant::query()->with(['plan', 'activeSubscription'])->findOrFail((int) ($arguments['merchant_id'] ?? 0));

        return [
            'id' => $tenant->id,
            'name' => $tenant->name,
            'subdomain' => $tenant->subdomain,
            'status' => $tenant->status,
            'plan' => $tenant->plan?->name,
            'subscription_status' => $tenant->activeSubscription?->status,
            'subscription_ends_at' => $tenant->activeSubscription?->ends_at?->toDateTimeString(),
            'products_count' => Product::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
            'orders_count' => Order::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
            'usage' => app(QuotaService::class)->usageSummary($tenant),
        ];
    }
}
