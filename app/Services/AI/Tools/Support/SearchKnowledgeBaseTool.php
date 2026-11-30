<?php

namespace App\Services\AI\Tools\Support;

use App\Services\AI\Knowledge\AiKnowledgeService;
use App\Services\AI\Tools\AiToolContext;
use App\Services\AI\Tools\AiToolInterface;

class SearchKnowledgeBaseTool implements AiToolInterface
{
    public function name(): string
    {
        return 'search_knowledge_base';
    }

    public function description(): string
    {
        return 'Search the Sannafly and tenant Knowledge Base for documentation, FAQs, policies, and troubleshooting guides.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'required' => ['query'],
            'properties' => [
                'query' => ['type' => 'string'],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 6],
            ],
        ];
    }

    public function scope(): string
    {
        return 'support';
    }

    public function riskLevel(): string
    {
        return self::RISK_READ;
    }

    public function requiredPermission(): ?string
    {
        return null;
    }

    public function execute(array $arguments, AiToolContext $context): array
    {
        $query = trim((string) ($arguments['query'] ?? ''));
        $limit = min(6, max(1, (int) ($arguments['limit'] ?? 4)));

        $results = app(AiKnowledgeService::class)->search($query, $context->tenant, $limit);

        return [
            'count' => count($results),
            'articles' => $results,
        ];
    }
}
