<?php

namespace App\Console\Commands;

use App\Services\Saas\SubscriptionService;
use Illuminate\Console\Command;

class ProcessSaasSubscriptionsCommand extends Command
{
    protected $signature = 'saas:process-subscriptions';

    protected $description = 'Process SaaS trial expirations, grace periods, and overdue subscription suspensions';

    public function handle(SubscriptionService $subscriptions): int
    {
        $result = $subscriptions->processLifecycle();

        $this->info(sprintf(
            'Processed subscriptions — trials_expired: %d, moved_to_grace: %d, suspended: %d',
            $result['trials_expired'],
            $result['moved_to_grace'],
            $result['suspended']
        ));

        return self::SUCCESS;
    }
}
