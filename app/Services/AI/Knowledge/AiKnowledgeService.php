<?php

namespace App\Services\AI\Knowledge;

use App\Models\AI\AiKnowledgeChunk;
use App\Models\AI\AiKnowledgeSource;
use App\Models\Tenant;
use Illuminate\Support\Str;

class AiKnowledgeService
{
    public function indexSource(AiKnowledgeSource $source): AiKnowledgeSource
    {
        $source->chunks()->delete();

        $chunks = $this->chunkText($source->content);
        foreach ($chunks as $index => $text) {
            AiKnowledgeChunk::query()->create([
                'ai_knowledge_source_id' => $source->id,
                'tenant_id' => $source->tenant_id,
                'chunk_index' => $index,
                'content' => $text,
                'keywords' => $this->extractKeywords($text),
                'embedding' => null,
                'token_estimate' => (int) ceil(mb_strlen($text) / 4),
            ]);
        }

        $source->update([
            'status' => 'indexed',
            'chunks_count' => count($chunks),
            'indexed_at' => now(),
        ]);

        return $source->fresh();
    }

    /**
     * Retrieve top matching knowledge chunks strictly scoped to the tenant or global platform docs.
     *
     * @return array<int, array{source_id: int, title: string, source_type: string, content: string, score: int}>
     */
    public function search(string $query, ?Tenant $tenant = null, int $limit = 4, ?string $locale = null): array
    {
        $terms = $this->tokenize($query);
        if ($terms === []) {
            return [];
        }

        $chunks = AiKnowledgeChunk::query()
            ->with('source:id,title,source_type,locale,is_active')
            ->whereHas('source', function ($q) use ($tenant, $locale): void {
                $q->where('is_active', true);
                if ($tenant !== null) {
                    $q->where(function ($inner) use ($tenant): void {
                        $inner->where('tenant_id', $tenant->id)->orWhereNull('tenant_id');
                    });
                } else {
                    $q->whereNull('tenant_id');
                }
                if ($locale !== null) {
                    $q->whereIn('locale', [$locale, 'en', 'ar']);
                }
            })
            ->limit(250)
            ->get();

        $scored = [];
        foreach ($chunks as $chunk) {
            $haystack = Str::lower($chunk->content.' '.($chunk->source?->title ?? '').' '.($chunk->keywords ?? ''));
            $score = 0;
            foreach ($terms as $term) {
                if (str_contains($haystack, $term)) {
                    $score += mb_strlen($term) >= 4 ? 3 : 1;
                }
            }
            if ($score > 0) {
                $scored[] = [
                    'source_id' => (int) $chunk->ai_knowledge_source_id,
                    'title' => (string) ($chunk->source?->title ?? 'Knowledge Base'),
                    'source_type' => (string) ($chunk->source?->source_type ?? 'guide'),
                    'content' => $chunk->content,
                    'score' => $score,
                ];
            }
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, $limit);
    }

    /**
     * @return array<int, string>
     */
    private function chunkText(string $text, int $maxLength = 700): array
    {
        $paragraphs = preg_split("/\r?\n\r?\n+/", trim($text)) ?: [];
        $chunks = [];
        $buffer = '';

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }
            if (mb_strlen($buffer."\n\n".$paragraph) > $maxLength && $buffer !== '') {
                $chunks[] = trim($buffer);
                $buffer = $paragraph;
            } else {
                $buffer = $buffer === '' ? $paragraph : $buffer."\n\n".$paragraph;
            }
        }

        if ($buffer !== '') {
            $chunks[] = trim($buffer);
        }

        return $chunks === [] && trim($text) !== '' ? [trim($text)] : $chunks;
    }

    private function extractKeywords(string $text): string
    {
        return implode(' ', array_slice(array_unique($this->tokenize($text)), 0, 25));
    }

    /**
     * @return array<int, string>
     */
    private function tokenize(string $text): array
    {
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', Str::lower($text)) ?? '';
        $parts = preg_split('/\s+/', trim($clean)) ?: [];

        return array_values(array_filter($parts, static fn (string $w): bool => mb_strlen($w) >= 2));
    }
}
