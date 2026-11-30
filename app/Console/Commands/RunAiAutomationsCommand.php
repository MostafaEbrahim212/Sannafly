<?php

namespace App\Console\Commands;

use App\Models\AI\AiAutomation;
use App\Services\AI\AiAutomationService;
use Illuminate\Console\Command;

class RunAiAutomationsCommand extends Command
{
    protected $signature = 'ai:run-automations';

    protected $description = 'Execute due scheduled AI automations across platform and tenants';

    public function handle(AiAutomationService $service): int
    {
        $due = AiAutomation::query()
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereNull('next_run_at')->orWhere('next_run_at', '<=', now());
            })
            ->with(['agent', 'tenant', 'notifyUser'])
            ->limit(25)
            ->get();

        $ran = 0;
        foreach ($due as $automation) {
            $service->run($automation);
            $ran++;
        }

        $this->info("Executed {$ran} due AI automation(s).");

        return self::SUCCESS;
    }
}
