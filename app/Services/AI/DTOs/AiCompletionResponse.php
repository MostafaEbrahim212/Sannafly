<?php

namespace App\Services\AI\DTOs;

class AiCompletionResponse
{
    /**
     * @param  array<int, array{id: string, name: string, arguments: array<string, mixed>}>  $toolCalls
     */
    public function __construct(
        public readonly string $content,
        public readonly array $toolCalls = [],
        public readonly int $inputTokens = 0,
        public readonly int $outputTokens = 0,
        public readonly float $estimatedCost = 0.0,
        public readonly string $modelId = '',
        public readonly int $latencyMs = 0,
        public readonly string $finishReason = 'stop',
    ) {}

    public function hasToolCalls(): bool
    {
        return $this->toolCalls !== [];
    }
}
