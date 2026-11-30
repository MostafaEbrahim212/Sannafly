<?php

namespace App\Services\AI\Tools\Merchant;

use App\Models\Product;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class GetProductDetailsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_product_details';
    }

    public function description(): string
    {
        return 'Get detailed information for a specific merchant product including prices and variations.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'required' => ['product_id'],
            'properties' => [
                'product_id' => ['type' => 'integer'],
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
        $product = Product::withoutTenantScope()
            ->where('tenant_id', $context->tenant?->id)
            ->with(['category:id,name,name_ar', 'brand:id,name', 'prices.priceType', 'variations'])
            ->findOrFail((int) ($arguments['product_id'] ?? 0));

        return [
            'id' => $product->id,
            'name' => $product->name,
            'name_ar' => $product->name_ar,
            'sku' => $product->sku,
            'status' => $product->status,
            'stock_quantity' => $product->stock_quantity,
            'category' => $product->category?->name,
            'brand' => $product->brand?->name,
            'prices' => $product->prices->map(static fn ($p): array => [
                'type' => $p->priceType?->slug,
                'amount' => $p->amount,
                'currency' => $p->currency,
            ])->all(),
            'variations_count' => $product->variations->count(),
        ];
    }
}
