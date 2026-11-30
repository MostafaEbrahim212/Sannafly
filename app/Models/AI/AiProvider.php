<?php

namespace App\Models\AI;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiProvider extends Model
{
    public const DRIVER_OPENAI = 'openai';

    public const DRIVER_GEMINI = 'gemini';

    public const DRIVER_ANTHROPIC = 'anthropic';

    public const DRIVER_OPENAI_COMPATIBLE = 'openai_compatible';

    protected $fillable = [
        'name',
        'slug',
        'driver',
        'base_url',
        'api_key',
        'default_model',
        'fallback_provider_id',
        'is_active',
        'timeout_seconds',
        'max_retries',
        'settings',
        'last_tested_at',
        'last_health_status',
        'last_error',
    ];

    protected $hidden = [
        'api_key',
    ];

    protected $appends = [
        'has_api_key',
    ];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'is_active' => 'boolean',
            'timeout_seconds' => 'integer',
            'max_retries' => 'integer',
            'settings' => 'array',
            'last_tested_at' => 'datetime',
        ];
    }

    public function getHasApiKeyAttribute(): bool
    {
        return ! empty($this->api_key);
    }

    public function models(): HasMany
    {
        return $this->hasMany(AiModel::class, 'ai_provider_id');
    }

    public function fallbackProvider(): BelongsTo
    {
        return $this->belongsTo(self::class, 'fallback_provider_id');
    }

    public function agents(): HasMany
    {
        return $this->hasMany(AiAgent::class, 'ai_provider_id');
    }
}
