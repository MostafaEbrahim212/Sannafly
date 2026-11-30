<?php

namespace App\Services\AI\Tools;

use App\Models\AI\AiAgent;
use App\Models\AI\AiConversation;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;

class AiToolContext
{
    public function __construct(
        public readonly AiAgent $agent,
        public readonly ?Tenant $tenant = null,
        public readonly ?User $user = null,
        public readonly ?Customer $customer = null,
        public readonly ?AiConversation $conversation = null,
        public readonly ?string $ipAddress = null,
    ) {}
}
