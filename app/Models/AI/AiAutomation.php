<?php

namespace App\Models\AI;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiAutomation extends Model
{
    protected $fillable = [
        'tenant_id',
        'ai_agent_id',
        'name',
        'name_ar',
        'prompt',
        'schedule_cron',
        'trigger_type',
        'is_active',
        'last_run_at',
        'next_run_at',
        'notify_user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_run_at' => 'datetime',
            'next_run_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agent_id');
    }

    public function notifyUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notify_user_id');
    }

    public function executions(): HasMany
    {
        return $this->hasMany(AiAutomationExecution::class, 'ai_automation_id');
    }
}
