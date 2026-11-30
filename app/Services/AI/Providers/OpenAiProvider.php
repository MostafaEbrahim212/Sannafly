<?php

namespace App\Services\AI\Providers;

use App\Exceptions\AiProviderException;
use App\Models\AI\AiProvider;
use App\Services\AI\DTOs\AiCompletionRequest;
use App\Services\AI\DTOs\AiCompletionResponse;
use Illuminate\Support\Facades\Http;

class OpenAiProvider implements AiProviderInterface
{
    public function chat(AiProvider $provider, AiCompletionRequest $request): AiCompletionResponse
    {
        $baseUrl = rtrim($provider->base_url ?: (string) config("ai.providers.{$provider->driver}.base_url", 'https://api.openai.com/v1'), '/');
        $apiKey = $provider->api_key ?: (string) config("ai.providers.{$provider->driver}.api_key", '');

        if ($provider->driver === AiProvider::DRIVER_OPENAI && $apiKey === '') {
            throw new AiProviderException("API key is not configured for provider [{$provider->name}].");
        }

        $messages = [
            ['role' => 'system', 'content' => $request->systemPrompt],
        ];
        foreach ($request->messages as $msg) {
            $entry = ['role' => $msg['role'], 'content' => (string) ($msg['content'] ?? '')];
            if (! empty($msg['tool_calls'])) {
                $entry['tool_calls'] = $msg['tool_calls'];
            }
            if (! empty($msg['tool_call_id'])) {
                $entry['tool_call_id'] = $msg['tool_call_id'];
            }
            if (! empty($msg['name'])) {
                $entry['name'] = $msg['name'];
            }
            $messages[] = $entry;
        }

        $payload = [
            'model' => $request->model ?: ($provider->default_model ?: 'gpt-4o-mini'),
            'messages' => $messages,
            'temperature' => $request->temperature,
            'max_tokens' => $request->maxTokens,
        ];

        if ($request->tools !== []) {
            $payload['tools'] = array_map(static fn (array $tool): array => [
                'type' => 'function',
                'function' => [
                    'name' => $tool['name'],
                    'description' => $tool['description'],
                    'parameters' => $tool['parameters'],
                ],
            ], $request->tools);
            $payload['tool_choice'] = 'auto';
        }

        $started = microtime(true);
        $client = Http::timeout($provider->timeout_seconds ?: 45)
            ->retry($provider->max_retries ?: 2, 250, throw: false)
            ->acceptJson();

        if ($apiKey !== '') {
            $client = $client->withToken($apiKey);
        }

        $response = $client->post("{$baseUrl}/chat/completions", $payload);
        $latencyMs = (int) round((microtime(true) - $started) * 1000);

        if ($response->failed()) {
            $msg = (string) ($response->json('error.message') ?? $response->body());
            throw new AiProviderException("OpenAI-compatible error ({$response->status()}): ".mb_substr($msg, 0, 240));
        }

        $json = $response->json();
        $choice = $json['choices'][0] ?? [];
        $message = $choice['message'] ?? [];
        $toolCalls = [];
        foreach ((array) ($message['tool_calls'] ?? []) as $tc) {
            $args = json_decode((string) ($tc['function']['arguments'] ?? '{}'), true);
            $toolCalls[] = [
                'id' => (string) ($tc['id'] ?? uniqid('tc_', true)),
                'name' => (string) ($tc['function']['name'] ?? ''),
                'arguments' => is_array($args) ? $args : [],
            ];
        }

        return new AiCompletionResponse(
            content: (string) ($message['content'] ?? ''),
            toolCalls: $toolCalls,
            inputTokens: (int) ($json['usage']['prompt_tokens'] ?? 0),
            outputTokens: (int) ($json['usage']['completion_tokens'] ?? 0),
            modelId: (string) ($json['model'] ?? $payload['model']),
            latencyMs: $latencyMs,
            finishReason: (string) ($choice['finish_reason'] ?? 'stop'),
        );
    }

    public function testConnection(AiProvider $provider): array
    {
        $baseUrl = rtrim($provider->base_url ?: (string) config("ai.providers.{$provider->driver}.base_url", 'https://api.openai.com/v1'), '/');
        $apiKey = $provider->api_key ?: (string) config("ai.providers.{$provider->driver}.api_key", '');
        $started = microtime(true);

        if ($provider->driver === AiProvider::DRIVER_OPENAI && $apiKey === '') {
            return ['ok' => false, 'message' => 'Missing API key.', 'latency_ms' => 0];
        }

        try {
            $client = Http::timeout(min(15, $provider->timeout_seconds ?: 15))->acceptJson();
            if ($apiKey !== '') {
                $client = $client->withToken($apiKey);
            }
            $res = $client->get("{$baseUrl}/models");
            $latencyMs = (int) round((microtime(true) - $started) * 1000);

            if ($res->successful()) {
                return ['ok' => true, 'message' => 'Connected successfully.', 'latency_ms' => $latencyMs];
            }

            return ['ok' => false, 'message' => "HTTP {$res->status()}: ".mb_substr((string) ($res->json('error.message') ?? $res->body()), 0, 160), 'latency_ms' => $latencyMs];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage(), 'latency_ms' => (int) round((microtime(true) - $started) * 1000)];
        }
    }

    public function embed(AiProvider $provider, string $text, ?string $model = null): array
    {
        $baseUrl = rtrim($provider->base_url ?: (string) config("ai.providers.{$provider->driver}.base_url", 'https://api.openai.com/v1'), '/');
        $apiKey = $provider->api_key ?: (string) config("ai.providers.{$provider->driver}.api_key", '');
        if ($apiKey === '' && $provider->driver === AiProvider::DRIVER_OPENAI) {
            return [];
        }

        $client = Http::timeout(20)->acceptJson();
        if ($apiKey !== '') {
            $client = $client->withToken($apiKey);
        }

        $res = $client->post("{$baseUrl}/embeddings", [
            'model' => $model ?: 'text-embedding-3-small',
            'input' => $text,
        ]);

        if ($res->failed()) {
            return [];
        }

        $vector = $res->json('data.0.embedding');

        return is_array($vector) ? array_map('floatval', $vector) : [];
    }
}
