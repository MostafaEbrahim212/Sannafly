<?php

namespace App\Models\AI;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiModel extends Model
{
    protected $fillable = [
        'ai_provider_id',
        'model_id',
        'display_name',
        'supports_tools',
        'supports_vision',
        'supports_streaming',
        'supports_embeddings',
        'context_window',
        'input_cost_per_1k',
        'output_cost_per_1k',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'supports_tools' => 'boolean',
            'supports_vision' => 'boolean',
            'supports_streaming' => 'boolean',
            'supports_embeddings' => 'boolean',
            'context_window' => 'integer',
            'input_cost_per_1k' => 'decimal:6',
            'output_cost_per_1k' => 'decimal:6',
            'is_active' => 'boolean',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'ai_provider_id');
    }
}
