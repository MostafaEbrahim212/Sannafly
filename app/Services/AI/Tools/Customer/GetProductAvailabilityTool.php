<?php

namespace App\Services\AI\Tools\Customer;

use App\Models\Product;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class GetProductAvailabilityTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_product_availability';
    }

    public function description(): string
    {
        return 'Check real-time stock availability and variations for a published store product.';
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
        $product = Product::withoutTenantScope()
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('status', 'published')
            ->where('visibility', '!=', 'private')
            ->with('variations')
            ->findOrFail((int) ($arguments['product_id'] ?? 0));

        return [
            'id' => $product->id,
            'name' => $product->name,
            'in_stock' => $product->hasAvailableStock(1),
            'stock_quantity' => $product->track_inventory ? $product->stock_quantity : null,
            'variations' => $product->variations->map(static fn ($v): array => [
                'id' => $v->id,
                'name' => $v->name,
                'in_stock' => $v->stock_quantity > 0 || $product->allow_backorder,
            ])->all(),
        ];
    }
}
