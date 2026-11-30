<?php

namespace App\Services\AI\Tools\Support;

use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class ClassifySupportIssueTool implements AiToolInterface
{
    public function name(): string
    {
        return 'classify_support_issue';
    }

    public function description(): string
    {
        return 'Classify a support message by category (billing, technical, domain, order, account) and urgency.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'required' => ['message'],
            'properties' => [
                'message' => ['type' => 'string'],
            ],
        ];
    }

    public function scope(): string
    {
        return 'support';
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
        $text = mb_strtolower((string) ($arguments['message'] ?? ''));
        $category = match (true) {
            str_contains($text, 'pay') || str_contains($text, 'invoice') || str_contains($text, 'دفع') || str_contains($text, 'فاتورة') => 'billing',
            str_contains($text, 'domain') || str_contains($text, 'dns') || str_contains($text, 'ssl') || str_contains($text, 'نطاق') => 'domain',
            str_contains($text, 'order') || str_contains($text, 'ship') || str_contains($text, 'طلب') || str_contains($text, 'شحن') => 'order',
            str_contains($text, 'login') || str_contains($text, 'password') || str_contains($text, 'دخول') => 'account',
            default => 'technical',
        };

        $urgent = str_contains($text, 'down') || str_contains($text, 'urgent') || str_contains($text, 'hack') || str_contains($text, 'متوقف') || str_contains($text, 'عاجل');

        return [
            'category' => $category,
            'urgency' => $urgent ? 'high' : 'normal',
            'escalate_to_human' => $urgent,
        ];
    }
}
