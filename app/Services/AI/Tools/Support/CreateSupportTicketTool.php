<?php

namespace App\Services\AI\Tools\Support;

use App\Models\ProductInquiry;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class CreateSupportTicketTool implements AiToolInterface
{
    public function name(): string
    {
        return 'create_support_ticket';
    }

    public function description(): string
    {
        return 'Create a customer support inquiry/ticket in the current store so human support can follow up.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'required' => ['name', 'message'],
            'properties' => [
                'name' => ['type' => 'string'],
                'email' => ['type' => 'string'],
                'phone' => ['type' => 'string'],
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
        return self::RISK_LOW_WRITE;
    }

    public function requiredPermission(): ?string
    {
        return null;
    }

    public function execute(array $arguments, AiToolContext $context): array
    {
        $inquiry = ProductInquiry::query()->create([
            'tenant_id' => $context->tenant?->id,
            'customer_name' => trim((string) ($arguments['name'] ?? 'Customer')),
            'customer_email' => $arguments['email'] ?? null,
            'customer_phone' => $arguments['phone'] ?? null,
            'message' => trim((string) ($arguments['message'] ?? '')),
            'status' => 'new',
        ]);

        return [
            'ticket_id' => $inquiry->id,
            'status' => $inquiry->status,
        ];
    }
}
