<?php

namespace App\Models\AI;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiApprovalRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXECUTED = 'executed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'ai_conversation_id',
        'agent_key',
        'tool_name',
        'action_title',
        'action_description',
        'arguments',
        'status',
        'confirmation_token',
        'expires_at',
        'decided_at',
        'decided_by',
        'execution_result',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'arguments' => 'array',
            'execution_result' => 'array',
            'expires_at' => 'datetime',
            'decided_at' => 'datetime',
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

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
