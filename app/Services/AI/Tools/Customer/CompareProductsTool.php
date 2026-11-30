<?php

namespace App\Services\AI\Tools\Customer;

use App\Models\Product;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class CompareProductsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'compare_products';
    }

    public function description(): string
    {
        return 'Compare 2 to 4 published products in the current store by price, stock, and specifications.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'required' => ['product_ids'],
            'properties' => [
                'product_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'minItems' => 2, 'maxItems' => 4],
            ],
        ];
    }

    public function scope(): string
    {
        return 'customer';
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
        $tenantId = $context->tenant?->id;
        $ids = array_slice(array_map('intval', (array) ($arguments['product_ids'] ?? [])), 0, 4);

        $products = Product::withoutTenantScope()
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('status', 'published')
            ->where('visibility', '!=', 'private')
            ->whereIn('id', $ids)
            ->with('prices')
            ->get();

        return [
            'products' => $products->map(static fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'name_ar' => $p->name_ar,
                'url' => "/products/{$p->slug}",
                'price' => optional($p->prices->first())->amount,
                'in_stock' => ! $p->track_inventory || $p->stock_quantity > 0 || $p->allow_backorder,
                'specifications' => $p->specifications,
            ])->all(),
        ];
    }
}
