<?php

namespace App\Models\AI;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAutomationExecution extends Model
{
    protected $fillable = [
        'ai_automation_id',
        'tenant_id',
        'status',
        'summary',
        'error_message',
        'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'duration_ms' => 'integer',
        ];
    }

    public function automation(): BelongsTo
    {
        return $this->belongsTo(AiAutomation::class, 'ai_automation_id');
    }
}
