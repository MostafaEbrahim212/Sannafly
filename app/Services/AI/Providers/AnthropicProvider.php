<?php

namespace App\Services\AI\Providers;

use App\Exceptions\AiProviderException;
use App\Models\AI\AiProvider;
use App\Services\AI\DTOs\AiCompletionRequest;
use App\Services\AI\DTOs\AiCompletionResponse;
use Illuminate\Support\Facades\Http;

class AnthropicProvider implements AiProviderInterface
{
    public function chat(AiProvider $provider, AiCompletionRequest $request): AiCompletionResponse
    {
        $baseUrl = rtrim($provider->base_url ?: (string) config('ai.providers.anthropic.base_url', 'https://api.anthropic.com/v1'), '/');
        $apiKey = $provider->api_key ?: (string) config('ai.providers.anthropic.api_key', '');

        if ($apiKey === '') {
            throw new AiProviderException("API key is not configured for Anthropic provider [{$provider->name}].");
        }

        $model = $request->model ?: ($provider->default_model ?: 'claude-3-5-sonnet-latest');
        $messages = [];
        foreach ($request->messages as $msg) {
            $role = $msg['role'] === 'assistant' ? 'assistant' : 'user';
            $messages[] = [
                'role' => $role,
                'content' => (string) ($msg['content'] ?? ''),
            ];
        }

        $payload = [
            'model' => $model,
            'system' => $request->systemPrompt,
            'messages' => $messages,
            'max_tokens' => $request->maxTokens,
            'temperature' => $request->temperature,
        ];

        if ($request->tools !== []) {
            $payload['tools'] = array_map(static fn (array $tool): array => [
                'name' => $tool['name'],
                'description' => $tool['description'],
                'input_schema' => $tool['parameters'],
            ], $request->tools);
        }

        $started = microtime(true);
        $res = Http::timeout($provider->timeout_seconds ?: 45)
            ->retry($provider->max_retries ?: 2, 250, throw: false)
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])
            ->acceptJson()
            ->post("{$baseUrl}/messages", $payload);

        $latencyMs = (int) round((microtime(true) - $started) * 1000);

        if ($res->failed()) {
            $msg = (string) ($res->json('error.message') ?? $res->body());
            throw new AiProviderException("Anthropic error ({$res->status()}): ".mb_substr($msg, 0, 240));
        }

        $json = $res->json();
        $textParts = [];
        $toolCalls = [];
        foreach ((array) ($json['content'] ?? []) as $block) {
            if (($block['type'] ?? '') === 'text') {
                $textParts[] = (string) ($block['text'] ?? '');
            } elseif (($block['type'] ?? '') === 'tool_use') {
                $toolCalls[] = [
                    'id' => (string) ($block['id'] ?? uniqid('ant_', true)),
                    'name' => (string) ($block['name'] ?? ''),
                    'arguments' => (array) ($block['input'] ?? []),
                ];
            }
        }

        return new AiCompletionResponse(
            content: implode("\n", $textParts),
            toolCalls: $toolCalls,
            inputTokens: (int) ($json['usage']['input_tokens'] ?? 0),
            outputTokens: (int) ($json['usage']['output_tokens'] ?? 0),
            modelId: (string) ($json['model'] ?? $model),
            latencyMs: $latencyMs,
            finishReason: (string) ($json['stop_reason'] ?? 'end_turn'),
        );
    }

    public function testConnection(AiProvider $provider): array
    {
        $baseUrl = rtrim($provider->base_url ?: (string) config('ai.providers.anthropic.base_url', 'https://api.anthropic.com/v1'), '/');
        $apiKey = $provider->api_key ?: (string) config('ai.providers.anthropic.api_key', '');
        if ($apiKey === '') {
            return ['ok' => false, 'message' => 'Missing Anthropic API key.', 'latency_ms' => 0];
        }

        $started = microtime(true);
        try {
            $res = Http::timeout(15)
                ->withHeaders([
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                ])
                ->acceptJson()
                ->get("{$baseUrl}/models");
            $latencyMs = (int) round((microtime(true) - $started) * 1000);

            return $res->successful()
                ? ['ok' => true, 'message' => 'Connected to Anthropic Claude.', 'latency_ms' => $latencyMs]
                : ['ok' => false, 'message' => "HTTP {$res->status()}: ".mb_substr((string) ($res->json('error.message') ?? $res->body()), 0, 160), 'latency_ms' => $latencyMs];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage(), 'latency_ms' => (int) round((microtime(true) - $started) * 1000)];
        }
    }

    public function embed(AiProvider $provider, string $text, ?string $model = null): array
    {
        return [];
    }
}
