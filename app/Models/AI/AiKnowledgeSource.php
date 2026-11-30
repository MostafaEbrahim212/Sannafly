<?php

namespace App\Models\AI;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiKnowledgeSource extends Model
{
    protected $fillable = [
        'tenant_id',
        'title',
        'source_type',
        'locale',
        'content',
        'status',
        'chunks_count',
        'indexed_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'chunks_count' => 'integer',
            'indexed_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(AiKnowledgeChunk::class, 'ai_knowledge_source_id');
    }
}
