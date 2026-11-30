<?php

namespace App\Models\AI;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiKnowledgeChunk extends Model
{
    protected $fillable = [
        'ai_knowledge_source_id',
        'tenant_id',
        'chunk_index',
        'content',
        'keywords',
        'embedding',
        'token_estimate',
    ];

    protected function casts(): array
    {
        return [
            'chunk_index' => 'integer',
            'embedding' => 'array',
            'token_estimate' => 'integer',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(AiKnowledgeSource::class, 'ai_knowledge_source_id');
    }
}
