<?php

namespace App\Services\AI\Tools\Merchant;

use App\Models\Coupon;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;
use Illuminate\Support\Str;

class SuggestDiscountTool implements AiToolInterface
{
    public function name(): string
    {
        return 'suggest_discount';
    }

    public function description(): string
    {
        return 'Create a promotional discount coupon in the merchant store (requires explicit human confirmation).';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'required' => ['code', 'type', 'value'],
            'properties' => [
                'code' => ['type' => 'string'],
                'type' => ['type' => 'string', 'enum' => ['percentage', 'fixed']],
                'value' => ['type' => 'number', 'minimum' => 1],
                'usage_limit' => ['type' => 'integer', 'minimum' => 1],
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
        return 'orders.manage';
    }

    public function execute(array $arguments, AiToolContext $context): array
    {
        $code = Str::upper(trim((string) ($arguments['code'] ?? '')));
        if ($code === '') {
            throw new \InvalidArgumentException('Coupon code is required.');
        }

        $coupon = Coupon::query()->create([
            'code' => $code,
            'type' => in_array($arguments['type'] ?? 'percentage', ['percentage', 'fixed'], true) ? $arguments['type'] : 'percentage',
            'value' => max(1, (float) ($arguments['value'] ?? 10)),
            'usage_limit' => isset($arguments['usage_limit']) ? max(1, (int) $arguments['usage_limit']) : 100,
            'is_active' => true,
            'starts_at' => now(),
            'expires_at' => now()->addDays(14),
        ]);

        return [
            'id' => $coupon->id,
            'code' => $coupon->code,
            'type' => $coupon->type,
            'value' => $coupon->value,
        ];
    }
}
