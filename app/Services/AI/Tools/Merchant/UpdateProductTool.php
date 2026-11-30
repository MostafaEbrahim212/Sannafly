<?php

namespace App\Services\AI\Tools\Merchant;

use App\Models\Product;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class UpdateProductTool implements AiToolInterface
{
    public function name(): string
    {
        return 'update_product';
    }

    public function description(): string
    {
        return 'Update an existing product name, description, status, or stock quantity (requires explicit confirmation).';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'required' => ['product_id'],
            'properties' => [
                'product_id' => ['type' => 'integer'],
                'name' => ['type' => 'string'],
                'name_ar' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'description_ar' => ['type' => 'string'],
                'status' => ['type' => 'string', 'enum' => ['draft', 'published', 'archived']],
                'stock_quantity' => ['type' => 'integer', 'minimum' => 0],
            ],
        ];
    }

    public function scope(): string
    {
        return 'merchant';
    }

    public function riskLevel(): string
    {
        return self::RISK_SENSITIVE;
    }

    public function requiredPermission(): ?string
    {
        return 'products.edit';
    }

    public function execute(array $arguments, AiToolContext $context): array
    {
        $product = Product::withoutTenantScope()
            ->where('tenant_id', $context->tenant?->id)
            ->findOrFail((int) ($arguments['product_id'] ?? 0));

        $updates = array_filter([
            'name' => $arguments['name'] ?? null,
            'name_ar' => $arguments['name_ar'] ?? null,
            'description' => $arguments['description'] ?? null,
            'description_ar' => $arguments['description_ar'] ?? null,
            'status' => $arguments['status'] ?? null,
            'stock_quantity' => isset($arguments['stock_quantity']) ? max(0, (int) $arguments['stock_quantity']) : null,
        ], static fn ($v): bool => $v !== null);

        $product->update($updates);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'updated_fields' => array_keys($updates),
        ];
    }
}
