<?php

namespace App\Services\AI\Tools\Customer;

use App\Models\Product;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class GetProductRecommendationsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_product_recommendations';
    }

    public function description(): string
    {
        return 'Recommend featured or in-stock published products in the current store.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 8],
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
        $limit = min(8, max(1, (int) ($arguments['limit'] ?? 4)));

        $products = Product::withoutTenantScope()
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('status', 'published')
            ->where('visibility', '!=', 'private')
            ->with('prices')
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return [
            'products' => $products->map(static fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'name_ar' => $p->name_ar,
                'url' => "/products/{$p->slug}",
                'price' => optional($p->prices->first())->amount,
                'currency' => optional($p->prices->first())->currency ?? 'EGP',
            ])->all(),
        ];
    }
}
