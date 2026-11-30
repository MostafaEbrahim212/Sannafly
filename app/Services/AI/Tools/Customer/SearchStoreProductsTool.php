<?php

namespace App\Services\AI\Tools\Customer;

use App\Models\Product;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class SearchStoreProductsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'search_store_products';
    }

    public function description(): string
    {
        return 'Search published, public products in the current merchant storefront by keyword or max budget.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string'],
                'max_price' => ['type' => 'number', 'minimum' => 0],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 12],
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
        $query = trim((string) ($arguments['query'] ?? ''));
        $maxPrice = isset($arguments['max_price']) ? (float) $arguments['max_price'] : null;
        $limit = min(12, max(1, (int) ($arguments['limit'] ?? 6)));

        $products = Product::withoutTenantScope()
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('status', 'published')
            ->where('visibility', '!=', 'private')
            ->when($query !== '', function ($q) use ($query): void {
                $q->where(function ($inner) use ($query): void {
                    $inner->where('name', 'like', "%{$query}%")
                        ->orWhere('name_ar', 'like', "%{$query}%")
                        ->orWhere('short_description', 'like', "%{$query}%")
                        ->orWhere('short_description_ar', 'like', "%{$query}%");
                });
            })
            ->with(['prices.priceType', 'category:id,name,name_ar'])
            ->orderByDesc('is_featured')
            ->limit($limit * 2)
            ->get();

        $results = [];
        foreach ($products as $p) {
            $price = optional($p->prices->first())->amount;
            if ($maxPrice !== null && $price !== null && (float) $price > $maxPrice) {
                continue;
            }
            $results[] = [
                'id' => $p->id,
                'name' => $p->name,
                'name_ar' => $p->name_ar,
                'slug' => $p->slug,
                'url' => "/products/{$p->slug}",
                'price' => $price,
                'currency' => optional($p->prices->first())->currency ?? 'EGP',
                'in_stock' => ! $p->track_inventory || $p->stock_quantity > 0 || $p->allow_backorder,
                'category' => $p->category?->name,
            ];
            if (count($results) >= $limit) {
                break;
            }
        }

        return ['count' => count($results), 'products' => $results];
    }
}
