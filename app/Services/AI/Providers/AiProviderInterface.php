<?php

namespace App\Services\AI\Providers;

use App\Models\AI\AiProvider;
use App\Services\AI\DTOs\AiCompletionRequest;
use App\Services\AI\DTOs\AiCompletionResponse;

interface AiProviderInterface
{
    public function chat(AiProvider $provider, AiCompletionRequest $request): AiCompletionResponse;

    /**
     * @return array{ok: bool, message: string, latency_ms: int}
     */
    public function testConnection(AiProvider $provider): array;

    /**
     * @return array<int, float>
     */
    public function embed(AiProvider $provider, string $text, ?string $model = null): array;
}
