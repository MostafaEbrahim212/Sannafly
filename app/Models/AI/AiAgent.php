<?php

namespace App\Models\AI;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiAgent extends Model
{
    protected $fillable = [
        'key',
        'name',
        'name_ar',
        'description',
        'description_ar',
        'scope',
        'ai_provider_id',
        'fallback_provider_id',
        'model_id',
        'system_prompt',
        'temperature',
        'max_tokens',
        'allowed_tools',
        'settings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:2',
            'max_tokens' => 'integer',
            'allowed_tools' => 'array',
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'ai_provider_id');
    }

    public function fallbackProvider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'fallback_provider_id');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(AiConversation::class, 'ai_agent_id');
    }
}
