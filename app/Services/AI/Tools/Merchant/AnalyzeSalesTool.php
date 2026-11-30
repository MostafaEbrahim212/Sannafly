<?php

namespace App\Services\AI\Tools\Merchant;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;
use Illuminate\Support\Facades\DB;

class AnalyzeSalesTool implements AiToolInterface
{
    public function name(): string
    {
        return 'analyze_sales';
    }

    public function description(): string
    {
        return 'Analyze merchant sales revenue, order count, average order value, and best-selling products for a period.';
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

        $summary = Order::withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', $since)
            ->whereNotIn('status', ['cancelled'])
            ->selectRaw('COUNT(*) as order_count, COALESCE(SUM(grand_total), 0) as total_revenue, COALESCE(AVG(grand_total), 0) as avg_order_value')
            ->first();

        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.tenant_id', $tenantId)
            ->where('orders.created_at', '>=', $since)
            ->whereNotIn('orders.status', ['cancelled'])
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->select('order_items.product_id', 'order_items.product_name', DB::raw('SUM(order_items.quantity) as qty_sold'), DB::raw('SUM(order_items.line_total) as revenue'))
            ->orderByDesc('qty_sold')
            ->limit(5)
            ->get();

        return [
            'period_days' => $days,
            'order_count' => (int) ($summary?->order_count ?? 0),
            'total_revenue' => round((float) ($summary?->total_revenue ?? 0), 2),
            'average_order_value' => round((float) ($summary?->avg_order_value ?? 0), 2),
            'top_products' => $topProducts->toArray(),
        ];
    }
}
