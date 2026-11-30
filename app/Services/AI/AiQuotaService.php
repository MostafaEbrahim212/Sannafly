<?php

namespace App\Services\AI;

use App\Exceptions\AiQuotaExceededException;
use App\Models\AI\AiUsageRecord;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class AiQuotaService
{
    public function hasFeature(Tenant $tenant, string $featureKey): bool
    {
        $tenant->loadMissing('plan.features');
        if (! $tenant->plan) {
            return true;
        }

        return $tenant->plan->hasFeature($featureKey);
    }

    public function assertCanUseAgent(Tenant $tenant, string $agentKey): void
    {
        $tenant->loadMissing('plan.features');
        if (! $tenant->plan) {
            return;
        }

        if ($agentKey === 'customer_shopping' && ! $this->hasFeature($tenant, 'ai_storefront_assistant')) {
            throw new AiQuotaExceededException(
                'ai_storefront_assistant',
                0,
                0,
                app()->getLocale() === 'ar'
                    ? 'مساعد التسوق الذكي غير متاح في باقتك الحالية.'
                    : 'Customer Shopping AI is not included in your current plan.'
            );
        }

        if (in_array($agentKey, ['merchant_assistant', 'marketing_assistant'], true) && ! $this->hasFeature($tenant, 'ai_assistant_enabled')) {
            throw new AiQuotaExceededException(
                'ai_assistant_enabled',
                0,
                0,
                app()->getLocale() === 'ar'
                    ? 'مساعد الذكاء الاصطناعي للتاجر غير متاح في باقتك الحالية.'
                    : 'Merchant AI Assistant is not included in your current plan.'
            );
        }

        $this->assertWithinMessageQuota($tenant);
        $this->assertWithinTokenQuota($tenant);
    }

    public function assertWithinMessageQuota(Tenant $tenant): void
    {
        $tenant->loadMissing('plan.features');
        if (! $tenant->plan) {
            return;
        }

        $limit = $tenant->plan->limitFor('ai_messages_per_month', -1);
        if ($limit < 0) {
            return;
        }

        $used = (int) AiUsageRecord::query()
            ->where('tenant_id', $tenant->id)
            ->where('period', now()->format('Y-m'))
            ->sum('requests_count');

        if ($used >= $limit) {
            throw new AiQuotaExceededException(
                'ai_messages_per_month',
                $used,
                $limit,
                app()->getLocale() === 'ar'
                    ? "تم استهلاك الحد الشهري لرسائل الذكاء الاصطناعي ({$used}/{$limit})."
                    : "Monthly AI message limit reached ({$used}/{$limit}). Upgrade your plan to continue."
            );
        }
    }

    public function assertWithinTokenQuota(Tenant $tenant): void
    {
        $tenant->loadMissing('plan.features');
        if (! $tenant->plan) {
            return;
        }

        $limit = $tenant->plan->limitFor('ai_tokens_per_month', -1);
        if ($limit < 0) {
            return;
        }

        $totals = AiUsageRecord::query()
            ->where('tenant_id', $tenant->id)
            ->where('period', now()->format('Y-m'))
            ->selectRaw('COALESCE(SUM(input_tokens + output_tokens), 0) as total_tokens')
            ->first();

        $used = (int) ($totals?->total_tokens ?? 0);

        if ($used >= $limit) {
            throw new AiQuotaExceededException(
                'ai_tokens_per_month',
                $used,
                $limit,
                app()->getLocale() === 'ar'
                    ? "تم استهلاك الحد الشهري لتوكنات الذكاء الاصطناعي ({$used}/{$limit})."
                    : "Monthly AI token limit reached ({$used}/{$limit})."
            );
        }
    }

    public function recordUsage(
        ?Tenant $tenant,
        string $agentKey,
        ?string $providerSlug,
        int $inputTokens,
        int $outputTokens,
        float $estimatedCost,
        bool $failed = false,
    ): void {
        $period = now()->format('Y-m');

        DB::transaction(function () use ($tenant, $agentKey, $providerSlug, $period, $inputTokens, $outputTokens, $estimatedCost, $failed): void {
            $record = AiUsageRecord::query()
                ->where('tenant_id', $tenant?->id)
                ->where('agent_key', $agentKey)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if (! $record) {
                AiUsageRecord::query()->create([
                    'tenant_id' => $tenant?->id,
                    'agent_key' => $agentKey,
                    'provider_slug' => $providerSlug,
                    'period' => $period,
                    'requests_count' => 1,
                    'failed_count' => $failed ? 1 : 0,
                    'input_tokens' => $inputTokens,
                    'output_tokens' => $outputTokens,
                    'estimated_cost' => $estimatedCost,
                ]);

                return;
            }

            $record->update([
                'provider_slug' => $providerSlug ?: $record->provider_slug,
                'requests_count' => $record->requests_count + 1,
                'failed_count' => $record->failed_count + ($failed ? 1 : 0),
                'input_tokens' => $record->input_tokens + $inputTokens,
                'output_tokens' => $record->output_tokens + $outputTokens,
                'estimated_cost' => (float) $record->estimated_cost + $estimatedCost,
            ]);
        });
    }

    /**
     * @return array{messages_used: int, messages_limit: int, tokens_used: int, tokens_limit: int, estimated_cost: float}
     */
    public function tenantMonthlySummary(Tenant $tenant): array
    {
        $tenant->loadMissing('plan.features');
        $period = now()->format('Y-m');

        $row = AiUsageRecord::query()
            ->where('tenant_id', $tenant->id)
            ->where('period', $period)
            ->selectRaw('COALESCE(SUM(requests_count), 0) as requests_count, COALESCE(SUM(input_tokens + output_tokens), 0) as tokens, COALESCE(SUM(estimated_cost), 0) as cost')
            ->first();

        return [
            'messages_used' => (int) ($row?->requests_count ?? 0),
            'messages_limit' => $tenant->plan ? $tenant->plan->limitFor('ai_messages_per_month', -1) : -1,
            'tokens_used' => (int) ($row?->tokens ?? 0),
            'tokens_limit' => $tenant->plan ? $tenant->plan->limitFor('ai_tokens_per_month', -1) : -1,
            'estimated_cost' => round((float) ($row?->cost ?? 0), 4),
        ];
    }
}
