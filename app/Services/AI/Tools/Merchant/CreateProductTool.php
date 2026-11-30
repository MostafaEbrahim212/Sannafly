<?php

namespace App\Services\AI\Tools\Merchant;

use App\Models\Product;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;
use App\Services\ProductService;
use App\Services\Saas\QuotaService;
use Illuminate\Support\Str;

class CreateProductTool implements AiToolInterface
{
    public function name(): string
    {
        return 'create_product';
    }

    public function description(): string
    {
        return 'Create a new product (as draft or published) in the merchant catalog, enforcing plan quotas.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'required' => ['name', 'sku'],
            'properties' => [
                'name' => ['type' => 'string'],
                'name_ar' => ['type' => 'string'],
                'sku' => ['type' => 'string'],
                'short_description' => ['type' => 'string'],
                'short_description_ar' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'description_ar' => ['type' => 'string'],
                'status' => ['type' => 'string', 'enum' => ['draft', 'published']],
                'stock_quantity' => ['type' => 'integer', 'minimum' => 0],
                'price' => ['type' => 'number', 'minimum' => 0],
            ],
        ];
    }

    public function scope(): string
    {
        return 'merchant';
    }

    public function riskLevel(): string
    {
        return self::RISK_LOW_WRITE;
    }

    public function requiredPermission(): ?string
    {
        return 'products.create';
    }

    public function execute(array $arguments, AiToolContext $context): array
    {
        $tenant = $context->tenant;
        if (! $tenant) {
            throw new \RuntimeException('Merchant tenant context required.');
        }

        $name = trim((string) ($arguments['name'] ?? ''));
        $sku = trim((string) ($arguments['sku'] ?? ''));
        if ($name === '' || $sku === '') {
            throw new \InvalidArgumentException('Product name and SKU are required.');
        }

        $payload = [
            'name' => $name,
            'name_ar' => $arguments['name_ar'] ?? null,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'sku' => $sku,
            'short_description' => $arguments['short_description'] ?? null,
            'short_description_ar' => $arguments['short_description_ar'] ?? null,
            'description' => $arguments['description'] ?? null,
            'description_ar' => $arguments['description_ar'] ?? null,
            'status' => in_array($arguments['status'] ?? 'draft', ['draft', 'published'], true) ? ($arguments['status'] ?? 'draft') : 'draft',
            'visibility' => 'public',
            'stock_quantity' => max(0, (int) ($arguments['stock_quantity'] ?? 0)),
            'track_inventory' => true,
        ];

        $product = app(QuotaService::class)->consumeAtomically($tenant, 'max_products', function () use ($payload): Product {
            return app(ProductService::class)->createProduct($payload, [], []);
        });

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'status' => $product->status,
            'edit_url' => "/admin/products/{$product->id}/edit",
        ];
    }
}
