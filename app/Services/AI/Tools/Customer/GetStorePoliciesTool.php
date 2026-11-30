<?php

namespace App\Services\AI\Tools\Customer;

use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;
use App\Services\SettingsService;

class GetStorePoliciesTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_store_policies';
    }

    public function description(): string
    {
        return 'Read the merchant configured shipping, return, refund, and contact policies.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => new \stdClass];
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
        $settings = app(SettingsService::class);

        return [
            'store_name' => $settings->get('store_name', $context->tenant?->name ?? 'Sannafly Store'),
            'shipping_policy' => $settings->get('policy_shipping', 'Standard shipping rates apply at checkout.'),
            'return_policy' => $settings->get('policy_returns', 'Please contact store support for return eligibility.'),
            'contact_email' => $settings->get('store_email', ''),
            'contact_phone' => $settings->get('store_phone', ''),
        ];
    }
}
