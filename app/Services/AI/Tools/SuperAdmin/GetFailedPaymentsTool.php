<?php

namespace App\Services\AI\Tools\SuperAdmin;

use App\Models\SubscriptionPayment;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class GetFailedPaymentsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'get_failed_payments';
    }

    public function description(): string
    {
        return 'List recent failed subscription payments and affected merchants.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 30],
            ],
        ];
    }

    public function scope(): string
    {
        return 'super_admin';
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
        $limit = min(30, max(1, (int) ($arguments['limit'] ?? 15)));

        $payments = SubscriptionPayment::query()
            ->with(['tenant:id,name,subdomain', 'plan:id,name'])
            ->where('status', 'failed')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return [
            'count' => $payments->count(),
            'payments' => $payments->map(static fn (SubscriptionPayment $p): array => [
                'id' => $p->id,
                'tenant' => $p->tenant?->name,
                'plan' => $p->plan?->name,
                'gateway' => $p->gateway,
                'amount' => $p->amount,
                'currency' => $p->currency,
                'created_at' => $p->created_at?->toDateTimeString(),
            ])->all(),
        ];
    }
}
