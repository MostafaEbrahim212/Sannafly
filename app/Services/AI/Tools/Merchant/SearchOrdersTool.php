<?php

namespace App\Services\AI\Tools\Merchant;

use App\Models\Order;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class SearchOrdersTool implements AiToolInterface
{
    public function name(): string
    {
        return 'search_orders';
    }

    public function description(): string
    {
        return 'Search merchant orders by order number, customer name, phone, or status.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string'],
                'status' => ['type' => 'string'],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 25],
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
        return 'orders.view';
    }

    public function execute(array $arguments, AiToolContext $context): array
    {
        $query = trim((string) ($arguments['query'] ?? ''));
        $status = $arguments['status'] ?? null;
        $limit = min(25, max(1, (int) ($arguments['limit'] ?? 10)));

        $orders = Order::withoutTenantScope()
            ->where('tenant_id', $context->tenant?->id)
            ->when($query !== '', function ($q) use ($query): void {
                $q->where(function ($inner) use ($query): void {
                    $inner->where('order_number', 'like', "%{$query}%")
                        ->orWhere('customer_name', 'like', "%{$query}%")
                        ->orWhere('customer_phone', 'like', "%{$query}%");
                });
            })
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'order_number', 'customer_name', 'status', 'payment_status', 'grand_total', 'currency', 'created_at']);

        return [
            'count' => $orders->count(),
            'orders' => $orders->toArray(),
        ];
    }
}
