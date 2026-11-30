<?php

namespace App\Services\AI\DTOs;

class AiCompletionRequest
{
    /**
     * @param  array<int, array{role: string, content: string, tool_calls?: array<int, mixed>, tool_call_id?: string, name?: string}>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     */
    public function __construct(
        public readonly string $model,
        public readonly string $systemPrompt,
        public readonly array $messages,
        public readonly array $tools = [],
        public readonly float $temperature = 0.3,
        public readonly int $maxTokens = 2048,
    ) {}
}
