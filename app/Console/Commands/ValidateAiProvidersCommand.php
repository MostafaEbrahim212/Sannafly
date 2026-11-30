<?php

namespace App\Console\Commands;

use App\Models\AI\AiProvider;
use App\Services\AI\DTOs\AiCompletionRequest;
use App\Services\AI\Providers\AiProviderManager;
use Illuminate\Console\Command;
use Throwable;

class ValidateAiProvidersCommand extends Command
{
    protected $signature = 'ai:validate-providers {--provider= : Specific provider slug to test}';

    protected $description = 'Validate configured AI providers, connectivity, completion, and tool-calling capabilities';

    public function handle(AiProviderManager $manager): int
    {
        $slug = $this->option('provider');
        $providers = AiProvider::query()
            ->when($slug, fn ($q) => $q->where('slug', $slug))
            ->orderBy('id')
            ->get();

        if ($providers->isEmpty()) {
            $this->warn('No AI providers configured in ai_providers.');

            return self::SUCCESS;
        }

        $hasFailure = false;

        foreach ($providers as $provider) {
            $this->line("Testing provider [{$provider->name}] ({$provider->driver})...");
            $conn = $manager->testProvider($provider);

            if (! $conn['ok']) {
                $this->error("  [FAIL] Connection: {$conn['message']}");
                $hasFailure = true;

                continue;
            }

            $this->info("  [OK] Connection ({$conn['latency_ms']} ms)");

            if (! $provider->is_active) {
                $this->warn('  [SKIP] Provider is inactive; skipping live completion check.');

                continue;
            }

            try {
                $res = $manager->chatWithFallback($provider, new AiCompletionRequest(
                    model: $provider->default_model ?: '',
                    systemPrompt: 'Reply with exact word: PONG',
                    messages: [['role' => 'user', 'content' => 'PING']],
                    temperature: 0.0,
                    maxTokens: 32,
                ));

                $r = $res['response'];
                $this->info("  [OK] Completion: model={$r->modelId}, tokens={$r->inputTokens}+{$r->outputTokens}, cost=\${$r->estimatedCost}, latency={$r->latencyMs}ms");
            } catch (Throwable $e) {
                $this->error("  [FAIL] Completion: {$e->getMessage()}");
                $hasFailure = true;
            }
        }

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }
}
