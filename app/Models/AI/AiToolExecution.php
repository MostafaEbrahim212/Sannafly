<?php

namespace App\Models\AI;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiToolExecution extends Model
{
    protected $fillable = [
        'tenant_id',
        'ai_conversation_id',
        'ai_message_id',
        'user_id',
        'agent_key',
        'tool_name',
        'arguments',
        'result',
        'status',
        'execution_time_ms',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'arguments' => 'array',
            'result' => 'array',
            'execution_time_ms' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
