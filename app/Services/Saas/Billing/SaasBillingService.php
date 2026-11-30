<?php

namespace App\Services\Saas\Billing;

use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Services\Saas\SubscriptionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SaasBillingService
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function createCheckout(
        Tenant $tenant,
        Plan $plan,
        string $billingCycle = 'monthly',
        string $gateway = 'manual_bank',
    ): SubscriptionPayment {
        $amount = $billingCycle === 'yearly' ? $plan->yearly_price : $plan->monthly_price;
        $reference = 'SAAS-'.strtoupper(Str::random(12));

        return SubscriptionPayment::query()->create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $tenant->activeSubscription?->id,
            'plan_id' => $plan->id,
            'amount' => $amount,
            'currency' => $plan->currency ?? 'EGP',
            'gateway' => $gateway,
            'transaction_reference' => $reference,
            'status' => 'pending',
            'payload' => [
                'billing_cycle' => $billingCycle,
                'initiated_at' => now()->toIso8601String(),
            ],
        ]);
    }

    public function verifyWebhookSignature(string $driver, string $rawBody, ?string $signature): bool
    {
        $secret = (string) config("saas.webhooks.{$driver}.secret", '');
        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, trim($signature));
    }

    /**
     * Process a verified webhook idempotently. Only verified paid payloads activate subscriptions.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleVerifiedWebhook(string $driver, array $payload, string $rawBody, ?string $signature): SubscriptionPayment
    {
        if (! $this->verifyWebhookSignature($driver, $rawBody, $signature)) {
            throw new RuntimeException('Invalid SaaS webhook signature.');
        }

        $transactionId = (string) ($payload['transaction_id'] ?? $payload['reference'] ?? '');
        if ($transactionId === '') {
            throw new RuntimeException('Missing transaction_id in webhook payload.');
        }

        $eventStatus = strtolower((string) ($payload['status'] ?? ''));

        return DB::transaction(function () use ($driver, $transactionId, $eventStatus, $payload): SubscriptionPayment {
            $payment = SubscriptionPayment::query()
                ->where('gateway', $driver)
                ->where('transaction_reference', $transactionId)
                ->with(['tenant', 'plan'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->status === 'paid') {
                return $payment;
            }

            if (in_array($eventStatus, ['paid', 'succeeded', 'captured'], true)) {
                $payment->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'payload' => array_merge($payment->payload ?? [], ['webhook_payload' => $payload]),
                ]);

                if ($payment->tenant && $payment->plan) {
                    $cycle = (string) data_get($payment->payload, 'billing_cycle', 'monthly');
                    $this->subscriptions->activatePaidSubscription($payment->tenant, $payment->plan, $cycle);
                }
            } elseif (in_array($eventStatus, ['failed', 'cancelled', 'declined'], true)) {
                $payment->update([
                    'status' => 'failed',
                    'payload' => array_merge($payment->payload ?? [], ['webhook_payload' => $payload]),
                ]);
            }

            return $payment->fresh();
        });
    }
}
