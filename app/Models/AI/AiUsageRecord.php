<?php

namespace App\Models\AI;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiUsageRecord extends Model
{
    protected $fillable = [
        'tenant_id',
        'agent_key',
        'provider_slug',
        'period',
        'requests_count',
        'failed_count',
        'input_tokens',
        'output_tokens',
        'estimated_cost',
    ];

    protected function casts(): array
    {
        return [
            'requests_count' => 'integer',
            'failed_count' => 'integer',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'estimated_cost' => 'decimal:6',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
