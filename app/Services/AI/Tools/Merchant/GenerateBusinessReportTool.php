<?php

namespace App\Services\AI\Tools\Merchant;

use App\Models\Order;
use App\Models\Product;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class GenerateBusinessReportTool implements AiToolInterface
{
    public function name(): string
    {
        return 'generate_business_report';
    }

    public function description(): string
    {
        return 'Generate a comprehensive merchant business snapshot comparing current period vs previous period.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 90],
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
        $days = min(90, max(1, (int) ($arguments['days'] ?? 7)));

        $currentStart = now()->subDays($days);
        $prevStart = now()->subDays($days * 2);

        $current = Order::withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', $currentStart)
            ->whereNotIn('status', ['cancelled'])
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(grand_total), 0) as revenue')
            ->first();

        $previous = Order::withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$prevStart, $currentStart])
            ->whereNotIn('status', ['cancelled'])
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(grand_total), 0) as revenue')
            ->first();

        $totalProducts = Product::withoutTenantScope()->where('tenant_id', $tenantId)->count();
        $lowStock = Product::withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->where('track_inventory', true)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->count();

        return [
            'period_days' => $days,
            'current_orders' => (int) ($current?->orders ?? 0),
            'current_revenue' => round((float) ($current?->revenue ?? 0), 2),
            'previous_orders' => (int) ($previous?->orders ?? 0),
            'previous_revenue' => round((float) ($previous?->revenue ?? 0), 2),
            'total_products' => $totalProducts,
            'low_stock_products' => $lowStock,
        ];
    }
}
