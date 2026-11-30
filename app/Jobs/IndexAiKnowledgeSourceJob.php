<?php

namespace App\Jobs;

use App\Models\AI\AiKnowledgeSource;
use App\Services\AI\Knowledge\AiKnowledgeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IndexAiKnowledgeSourceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60];

    public function __construct(public readonly int $sourceId) {}

    public function handle(AiKnowledgeService $knowledge): void
    {
        $source = AiKnowledgeSource::query()->find($this->sourceId);
        if (! $source) {
            return;
        }

        $knowledge->indexSource($source);
    }
}
