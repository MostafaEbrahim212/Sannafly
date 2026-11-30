<?php

namespace App\Services\AI\Providers;

use App\Exceptions\AiProviderException;
use App\Models\AI\AiModel;
use App\Models\AI\AiProvider;
use App\Services\AI\DTOs\AiCompletionRequest;
use App\Services\AI\DTOs\AiCompletionResponse;
use Throwable;

class AiProviderManager
{
    public function driver(AiProvider $provider): AiProviderInterface
    {
        return match ($provider->driver) {
            AiProvider::DRIVER_OPENAI, AiProvider::DRIVER_OPENAI_COMPATIBLE => app(OpenAiProvider::class),
            AiProvider::DRIVER_GEMINI => app(GeminiProvider::class),
            AiProvider::DRIVER_ANTHROPIC => app(AnthropicProvider::class),
            default => throw new AiProviderException("Unsupported AI provider driver [{$provider->driver}]."),
        };
    }

    /**
     * Execute chat completion with automatic fallback provider support and cost estimation.
     *
     * @return array{response: AiCompletionResponse, provider: AiProvider}
     */
    public function chatWithFallback(
        AiProvider $primary,
        AiCompletionRequest $request,
        ?AiProvider $explicitFallback = null,
    ): array {
        try {
            $response = $this->executeAndPrice($primary, $request);

            return ['response' => $response, 'provider' => $primary];
        } catch (Throwable $primaryError) {
            $primary->update([
                'last_health_status' => 'degraded',
                'last_error' => mb_substr($primaryError->getMessage(), 0, 500),
            ]);

            $fallback = $explicitFallback ?? $primary->fallbackProvider;
            if (! $fallback || ! $fallback->is_active) {
                throw $primaryError instanceof AiProviderException
                    ? $primaryError
                    : new AiProviderException($primaryError->getMessage(), 0, $primaryError);
            }

            $fallbackRequest = new AiCompletionRequest(
                model: $fallback->default_model ?: $request->model,
                systemPrompt: $request->systemPrompt,
                messages: $request->messages,
                tools: $request->tools,
                temperature: $request->temperature,
                maxTokens: $request->maxTokens,
            );

            $response = $this->executeAndPrice($fallback, $fallbackRequest);

            return ['response' => $response, 'provider' => $fallback];
        }
    }

    public function testProvider(AiProvider $provider): array
    {
        $result = $this->driver($provider)->testConnection($provider);
        $provider->update([
            'last_tested_at' => now(),
            'last_health_status' => $result['ok'] ? 'healthy' : 'error',
            'last_error' => $result['ok'] ? null : mb_substr($result['message'], 0, 500),
        ]);

        return $result;
    }

    private function executeAndPrice(AiProvider $provider, AiCompletionRequest $request): AiCompletionResponse
    {
        if (! $provider->is_active) {
            throw new AiProviderException("AI provider [{$provider->name}] is currently disabled.");
        }

        $response = $this->driver($provider)->chat($provider, $request);

        $provider->update([
            'last_health_status' => 'healthy',
            'last_error' => null,
        ]);

        $cost = $this->estimateCost($provider, $response->modelId ?: $request->model, $response->inputTokens, $response->outputTokens);

        return new AiCompletionResponse(
            content: $response->content,
            toolCalls: $response->toolCalls,
            inputTokens: $response->inputTokens,
            outputTokens: $response->outputTokens,
            estimatedCost: $cost,
            modelId: $response->modelId,
            latencyMs: $response->latencyMs,
            finishReason: $response->finishReason,
        );
    }

    public function estimateCost(AiProvider $provider, string $modelId, int $inputTokens, int $outputTokens): float
    {
        $model = AiModel::query()
            ->where('ai_provider_id', $provider->id)
            ->where('model_id', $modelId)
            ->first();

        if (! $model) {
            return 0.0;
        }

        $inputCost = ($inputTokens / 1000) * (float) $model->input_cost_per_1k;
        $outputCost = ($outputTokens / 1000) * (float) $model->output_cost_per_1k;

        return round($inputCost + $outputCost, 6);
    }
}
