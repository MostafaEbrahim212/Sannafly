<?php

namespace App\Services\AI\Tools\SuperAdmin;

use App\Models\Tenant;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class SearchMerchantsTool implements AiToolInterface
{
    public function name(): string
    {
        return 'search_merchants';
    }

    public function description(): string
    {
        return 'Search SaaS merchants by name, subdomain, or status.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string'],
                'status' => ['type' => 'string', 'enum' => ['active', 'suspended', 'trial']],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 25],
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
        $query = trim((string) ($arguments['query'] ?? ''));
        $status = $arguments['status'] ?? null;
        $limit = min(25, max(1, (int) ($arguments['limit'] ?? 10)));

        $tenants = Tenant::query()
            ->with('plan:id,name')
            ->when($query !== '', function ($q) use ($query): void {
                $q->where(function ($inner) use ($query): void {
                    $inner->where('name', 'like', "%{$query}%")
                        ->orWhere('subdomain', 'like', "%{$query}%")
                        ->orWhere('custom_domain', 'like', "%{$query}%");
                });
            })
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'name', 'subdomain', 'custom_domain', 'plan_id', 'status', 'created_at']);

        return [
            'count' => $tenants->count(),
            'merchants' => $tenants->map(static fn (Tenant $t): array => [
                'id' => $t->id,
                'name' => $t->name,
                'subdomain' => $t->subdomain,
                'plan' => $t->plan?->name,
                'status' => $t->status,
                'created_at' => $t->created_at?->toDateString(),
            ])->all(),
        ];
    }
}
