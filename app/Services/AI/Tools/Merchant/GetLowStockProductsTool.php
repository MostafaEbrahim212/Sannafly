<?php

namespace App\Services\AI\Tools\Merchant;

use App\Models\Product;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class GetLowStockProductsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_low_stock_products';
    }

    public function description(): string
    {
        return 'List low-stock and out-of-stock products for the merchant store.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50],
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
        return 'inventory.view';
    }

    public function execute(array $arguments, AiToolContext $context): array
    {
        $limit = min(50, max(1, (int) ($arguments['limit'] ?? 20)));

        $items = Product::withoutTenantScope()
            ->where('tenant_id', $context->tenant?->id)
            ->where('track_inventory', true)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity')
            ->limit($limit)
            ->get(['id', 'name', 'name_ar', 'sku', 'stock_quantity', 'low_stock_threshold']);

        return [
            'count' => $items->count(),
            'out_of_stock_count' => $items->where('stock_quantity', '<=', 0)->count(),
            'items' => $items->toArray(),
        ];
    }
}
