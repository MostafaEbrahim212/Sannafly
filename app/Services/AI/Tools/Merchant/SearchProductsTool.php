<?php

namespace App\Services\AI\Tools\Merchant;

use App\Models\Product;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class SearchProductsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'search_products';
    }

    public function description(): string
    {
        return 'Search products in the authenticated merchant catalog by name, SKU, or status.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string', 'description' => 'Search keyword for product name, Arabic name, or SKU'],
                'status' => ['type' => 'string', 'enum' => ['draft', 'published', 'archived']],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 25],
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
        return 'products.view';
    }

    public function execute(array $arguments, AiToolContext $context): array
    {
        $tenantId = $context->tenant?->id;
        $query = trim((string) ($arguments['query'] ?? ''));
        $status = $arguments['status'] ?? null;
        $limit = min(25, max(1, (int) ($arguments['limit'] ?? 10)));

        $products = Product::withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->when($query !== '', function ($q) use ($query): void {
                $q->where(function ($inner) use ($query): void {
                    $inner->where('name', 'like', "%{$query}%")
                        ->orWhere('name_ar', 'like', "%{$query}%")
                        ->orWhere('sku', 'like', "%{$query}%");
                });
            })
            ->when($status, fn ($q) => $q->where('status', $status))
            ->with('prices.priceType')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return [
            'count' => $products->count(),
            'products' => $products->map(static fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'name_ar' => $p->name_ar,
                'sku' => $p->sku,
                'status' => $p->status,
                'stock_quantity' => $p->stock_quantity,
                'price' => optional($p->prices->first())->amount,
            ])->all(),
        ];
    }
}
