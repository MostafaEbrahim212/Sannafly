<?php

namespace App\Services\Saas;

use App\Exceptions\QuotaExceededException;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\UsageRecord;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class QuotaService
{
    public const METRICS = [
        'max_products',
        'max_orders_per_month',
        'max_staff',
        'max_custom_domains',
    ];

    public function limitFor(Tenant $tenant, string $metric): int
    {
        $tenant->loadMissing('plan.features');
        if (! $tenant->plan) {
            return -1;
        }

        return $tenant->plan->limitFor($metric, -1);
    }

    public function currentUsage(Tenant $tenant, string $metric): int
    {
        $period = $this->periodFor($metric);
        $cacheKey = "saas.usage.{$tenant->id}.{$metric}.{$period}";

        return Cache::remember($cacheKey, 60, fn (): int => $this->liveUsage($tenant, $metric));
    }

    public function liveUsage(Tenant $tenant, string $metric): int
    {
        $period = $this->periodFor($metric);
        $count = match ($metric) {
            'max_products' => Product::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
            'max_orders_per_month' => Order::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count(),
            'max_staff' => User::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
            'max_custom_domains' => TenantDomain::query()->where('tenant_id', $tenant->id)->count(),
            default => 0,
        };

        UsageRecord::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'metric' => $metric, 'period' => $period],
            ['used' => $count]
        );

        return $count;
    }

    public function canConsume(Tenant $tenant, string $metric, int $increment = 1): bool
    {
        $limit = $this->limitFor($tenant, $metric);
        if ($limit < 0) {
            return true;
        }

        return ($this->currentUsage($tenant, $metric) + $increment) <= $limit;
    }

    public function assertWithinQuota(Tenant $tenant, string $metric, int $increment = 1): void
    {
        if (DB::transactionLevel() > 0) {
            $tenant = Tenant::query()->whereKey($tenant->id)->lockForUpdate()->first() ?? $tenant;
        }

        $limit = $this->limitFor($tenant, $metric);
        if ($limit < 0) {
            return;
        }

        $used = $this->liveUsage($tenant, $metric);
        if (($used + $increment) > $limit) {
            $label = match ($metric) {
                'max_products' => app()->getLocale() === 'ar' ? 'المنتجات' : 'products',
                'max_orders_per_month' => app()->getLocale() === 'ar' ? 'الطلبات الشهرية' : 'monthly orders',
                'max_staff' => app()->getLocale() === 'ar' ? 'حسابات الموظفين' : 'staff accounts',
                'max_custom_domains' => app()->getLocale() === 'ar' ? 'النطاقات الخاصة' : 'custom domains',
                default => $metric,
            };

            $msg = app()->getLocale() === 'ar'
                ? "لقد وصلت إلى الحد الأقصى لباقتك في {$label} ({$used}/{$limit}). قم بترقية الباقة للمتابعة."
                : "You have reached your plan limit for {$label} ({$used}/{$limit}). Upgrade your plan to continue.";

            throw new QuotaExceededException($metric, $used, $limit, $msg);
        }
    }

    /**
     * Atomically verify quota under a tenant row lock and execute the mutation.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function consumeAtomically(Tenant $tenant, string $metric, callable $callback, int $increment = 1): mixed
    {
        return DB::transaction(function () use ($tenant, $metric, $callback, $increment): mixed {
            $lockedTenant = Tenant::query()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $this->assertWithinQuota($lockedTenant, $metric, $increment);
            $result = $callback();
            $this->forgetUsage($lockedTenant, $metric);

            return $result;
        });
    }

    public function forgetUsage(Tenant $tenant, ?string $metric = null): void
    {
        $metrics = $metric ? [$metric] : self::METRICS;
        foreach ($metrics as $m) {
            Cache::forget("saas.usage.{$tenant->id}.{$m}.{$this->periodFor($m)}");
        }
    }

    /**
     * @return array<string, array{used: int, limit: int, percent: int}>
     */
    public function usageSummary(Tenant $tenant): array
    {
        $summary = [];
        foreach (self::METRICS as $metric) {
            $used = $this->liveUsage($tenant, $metric);
            $limit = $this->limitFor($tenant, $metric);
            $summary[$metric] = [
                'used' => $used,
                'limit' => $limit,
                'percent' => $limit > 0 ? min(100, (int) round(($used / $limit) * 100)) : 0,
            ];
        }

        return $summary;
    }

    private function periodFor(string $metric): string
    {
        return $metric === 'max_orders_per_month' ? now()->format('Y-m') : 'lifetime';
    }
}
