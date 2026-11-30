<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Tenant;
use App\Services\OrderService;
use App\Services\SettingsService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid';

    protected $description = 'Cancel expired unpaid orders and release their reserved stock and coupons.';

    public function handle(SettingsService $settings, OrderService $orderService, TenantContext $tenantContext): int
    {
        $expiredCount = 0;

        if (config('saas.mode', false)) {
            Tenant::query()->chunkById(50, function ($tenants) use ($settings, $orderService, $tenantContext, &$expiredCount): void {
                foreach ($tenants as $tenant) {
                    $expiredCount += $tenantContext->runForTenant(
                        $tenant,
                        fn (): int => $this->expireForCurrentContext($settings, $orderService)
                    );
                }
            });
            $expiredCount += $this->expireForCurrentContext($settings, $orderService, true);
        } else {
            $expiredCount = $this->expireForCurrentContext($settings, $orderService);
        }

        $this->info("Expired {$expiredCount} unpaid order(s).");

        return self::SUCCESS;
    }

    private function expireForCurrentContext(SettingsService $settings, OrderService $orderService, bool $onlyUnscoped = false): int
    {
        $onlineTtl = (int) $settings->get('unpaid_online_ttl_minutes', 60);
        $bankTtl = (int) $settings->get('unpaid_bank_transfer_ttl_minutes', 1440);
        $codTtl = (int) $settings->get('unpaid_cod_ttl_minutes', 0);

        $buckets = [
            ['drivers' => ['fawry', 'myfatoorah', 'paymob', 'kashier'], 'ttl' => $onlineTtl],
            ['drivers' => ['bank_transfer'], 'ttl' => $bankTtl],
            ['drivers' => ['cod', 'cash'], 'ttl' => $codTtl],
        ];

        $expiredCount = 0;

        foreach ($buckets as $bucket) {
            if ($bucket['ttl'] <= 0) {
                continue;
            }

            $cutoff = now()->subMinutes($bucket['ttl']);

            $candidateIds = Order::query()
                ->when($onlyUnscoped, fn ($q) => $q->whereNull('tenant_id'))
                ->where('status', 'pending')
                ->where('payment_status', 'unpaid')
                ->where('created_at', '<=', $cutoff)
                ->whereHas('paymentMethod', fn ($q) => $q->whereIn('driver', $bucket['drivers']))
                ->pluck('id');

            foreach ($candidateIds as $orderId) {
                $cancelled = DB::transaction(function () use ($orderId, $cutoff, $orderService): bool {
                    $order = Order::query()->whereKey($orderId)->lockForUpdate()->first();
                    if (! $order || $order->status !== 'pending' || $order->payment_status !== 'unpaid') {
                        return false;
                    }
                    if ($order->created_at && $order->created_at->gt($cutoff)) {
                        return false;
                    }

                    $orderService->cancelOrder($order);

                    return true;
                });

                if ($cancelled) {
                    $expiredCount++;
                }
            }
        }

        return $expiredCount;
    }
}
