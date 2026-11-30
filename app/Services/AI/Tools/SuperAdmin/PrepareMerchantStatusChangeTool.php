<?php

namespace App\Services\AI\Tools\SuperAdmin;

use App\Models\Tenant;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class PrepareMerchantStatusChangeTool implements AiToolInterface
{
    public function name(): string
    {
        return 'prepare_merchant_status_change';
    }

    public function description(): string
    {
        return 'Suspend or reactivate a merchant tenant account (requires explicit Super Admin confirmation).';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'required' => ['merchant_id', 'status'],
            'properties' => [
                'merchant_id' => ['type' => 'integer'],
                'status' => ['type' => 'string', 'enum' => ['active', 'suspended']],
                'reason' => ['type' => 'string'],
            ],
        ];
    }

    public function scope(): string
    {
        return 'super_admin';
    }

    public function riskLevel(): string
    {
        return self::RISK_SENSITIVE;
    }

    public function requiredPermission(): ?string
    {
        return null;
    }

    public function execute(array $arguments, AiToolContext $context): array
    {
        $tenant = Tenant::query()->findOrFail((int) ($arguments['merchant_id'] ?? 0));
        $status = in_array($arguments['status'] ?? '', ['active', 'suspended'], true) ? $arguments['status'] : 'active';

        $tenant->update([
            'status' => $status,
            'suspended_at' => $status === 'suspended' ? now() : null,
        ]);

        return [
            'merchant_id' => $tenant->id,
            'name' => $tenant->name,
            'new_status' => $tenant->status,
        ];
    }
}
