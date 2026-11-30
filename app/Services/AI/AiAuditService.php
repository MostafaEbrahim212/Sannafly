<?php

namespace App\Services\AI;

use App\Models\AI\AiAuditLog;
use App\Models\Tenant;
use App\Models\User;

class AiAuditService
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function log(
        string $event,
        ?Tenant $tenant = null,
        ?User $user = null,
        ?string $agentKey = null,
        array $details = [],
        ?string $ipAddress = null,
    ): void {
        AiAuditLog::query()->create([
            'tenant_id' => $tenant?->id,
            'user_id' => $user?->id,
            'agent_key' => $agentKey,
            'event' => $event,
            'details' => $details,
            'ip_address' => $ipAddress,
        ]);
    }
}
