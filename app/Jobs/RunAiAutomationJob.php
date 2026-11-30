<?php

namespace App\Jobs;

use App\Models\AI\AiAutomation;
use App\Services\AI\AiAutomationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunAiAutomationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60];

    public function __construct(public readonly int $automationId) {}

    public function handle(AiAutomationService $service): void
    {
        $automation = AiAutomation::query()->with(['agent', 'tenant', 'notifyUser'])->find($this->automationId);
        if (! $automation || ! $automation->is_active) {
            return;
        }

        $service->run($automation);
    }
}
