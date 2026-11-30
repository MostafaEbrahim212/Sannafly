<?php

namespace App\Services\AI\Providers;

use App\Exceptions\AiProviderException;
use App\Models\AI\AiProvider;
use App\Services\AI\DTOs\AiCompletionRequest;
use App\Services\AI\DTOs\AiCompletionResponse;
use Illuminate\Support\Facades\Http;

class GeminiProvider implements AiProviderInterface
{
    public function chat(AiProvider $provider, AiCompletionRequest $request): AiCompletionResponse
    {
        $baseUrl = rtrim($provider->base_url ?: (string) config('ai.providers.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $apiKey = $provider->api_key ?: (string) config('ai.providers.gemini.api_key', '');

        if ($apiKey === '') {
            throw new AiProviderException("API key is not configured for Gemini provider [{$provider->name}].");
        }

        $model = $request->model ?: ($provider->default_model ?: 'gemini-2.0-flash');
        $contents = [];
        foreach ($request->messages as $msg) {
            $role = $msg['role'] === 'assistant' ? 'model' : 'user';
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => (string) ($msg['content'] ?? '')]],
            ];
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $request->systemPrompt]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => $request->temperature,
                'maxOutputTokens' => $request->maxTokens,
            ],
        ];

        if ($request->tools !== []) {
            $payload['tools'] = [[
                'functionDeclarations' => array_map(static fn (array $tool): array => [
                    'name' => $tool['name'],
                    'description' => $tool['description'],
                    'parameters' => $tool['parameters'],
                ], $request->tools),
            ]];
        }

        $started = microtime(true);
        $res = Http::timeout($provider->timeout_seconds ?: 45)
            ->retry($provider->max_retries ?: 2, 250, throw: false)
            ->acceptJson()
            ->post("{$baseUrl}/models/{$model}:generateContent?key={$apiKey}", $payload);

        $latencyMs = (int) round((microtime(true) - $started) * 1000);

        if ($res->failed()) {
            $msg = (string) ($res->json('error.message') ?? $res->body());
            throw new AiProviderException("Gemini error ({$res->status()}): ".mb_substr($msg, 0, 240));
        }

        $json = $res->json();
        $parts = (array) ($json['candidates'][0]['content']['parts'] ?? []);
        $textParts = [];
        $toolCalls = [];

        foreach ($parts as $part) {
            if (isset($part['text'])) {
                $textParts[] = (string) $part['text'];
            }
            if (isset($part['functionCall'])) {
                $toolCalls[] = [
                    'id' => uniqid('gem_', true),
                    'name' => (string) ($part['functionCall']['name'] ?? ''),
                    'arguments' => (array) ($part['functionCall']['args'] ?? []),
                ];
            }
        }

        return new AiCompletionResponse(
            content: implode("\n", $textParts),
            toolCalls: $toolCalls,
            inputTokens: (int) ($json['usageMetadata']['promptTokenCount'] ?? 0),
            outputTokens: (int) ($json['usageMetadata']['candidatesTokenCount'] ?? 0),
            modelId: $model,
            latencyMs: $latencyMs,
            finishReason: (string) ($json['candidates'][0]['finishReason'] ?? 'STOP'),
        );
    }

    public function testConnection(AiProvider $provider): array
    {
        $baseUrl = rtrim($provider->base_url ?: (string) config('ai.providers.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $apiKey = $provider->api_key ?: (string) config('ai.providers.gemini.api_key', '');
        if ($apiKey === '') {
            return ['ok' => false, 'message' => 'Missing Gemini API key.', 'latency_ms' => 0];
        }

        $started = microtime(true);
        try {
            $res = Http::timeout(15)->acceptJson()->get("{$baseUrl}/models?key={$apiKey}");
            $latencyMs = (int) round((microtime(true) - $started) * 1000);

            return $res->successful()
                ? ['ok' => true, 'message' => 'Connected to Google Gemini.', 'latency_ms' => $latencyMs]
                : ['ok' => false, 'message' => "HTTP {$res->status()}: ".mb_substr((string) ($res->json('error.message') ?? $res->body()), 0, 160), 'latency_ms' => $latencyMs];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage(), 'latency_ms' => (int) round((microtime(true) - $started) * 1000)];
        }
    }

    public function embed(AiProvider $provider, string $text, ?string $model = null): array
    {
        $baseUrl = rtrim($provider->base_url ?: (string) config('ai.providers.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $apiKey = $provider->api_key ?: (string) config('ai.providers.gemini.api_key', '');
        if ($apiKey === '') {
            return [];
        }

        $embedModel = $model ?: 'text-embedding-004';
        $res = Http::timeout(20)->acceptJson()->post("{$baseUrl}/models/{$embedModel}:embedContent?key={$apiKey}", [
            'content' => ['parts' => [['text' => $text]]],
        ]);

        $values = $res->json('embedding.values');

        return is_array($values) ? array_map('floatval', $values) : [];
    }
}
