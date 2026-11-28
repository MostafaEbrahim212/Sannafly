<?php

namespace App\Services\Saas;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function startTrial(Tenant $tenant, Plan $plan, ?int $trialDays = null): Subscription
    {
        return DB::transaction(function () use ($tenant, $plan, $trialDays): Subscription {
            $days = $trialDays ?? $plan->trial_days ?? (int) config('saas.trial_days', 14);
            $trialEnds = now()->addDays(max(1, $days));

            $sub = Subscription::query()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'billing_cycle' => 'trial',
                'status' => Subscription::STATUS_TRIALING,
                'amount' => 0,
                'currency' => $plan->currency,
                'trial_ends_at' => $trialEnds,
                'starts_at' => now(),
                'ends_at' => $trialEnds,
            ]);

            $tenant->update([
                'plan_id' => $plan->id,
                'status' => Tenant::STATUS_ACTIVE,
                'trial_ends_at' => $trialEnds,
            ]);

            $this->recordHistory($sub, $tenant, 'trial_started', null, $plan->id, null, Subscription::STATUS_TRIALING, "Trial started for {$days} days");

            return $sub;
        });
    }

    public function activatePaidSubscription(
        Tenant $tenant,
        Plan $plan,
        string $billingCycle = 'monthly',
        ?SubscriptionPayment $payment = null,
    ): Subscription {
        return DB::transaction(function () use ($tenant, $plan, $billingCycle, $payment): Subscription {
            $previous = $tenant->activeSubscription;
            $fromPlanId = $previous?->plan_id;
            $fromStatus = $previous?->status;

            if ($previous && $previous->isUsable()) {
                $previous->update(['status' => Subscription::STATUS_CANCELLED, 'cancelled_at' => now()]);
            }

            $amount = $billingCycle === 'yearly' ? $plan->yearly_price : $plan->monthly_price;
            $endsAt = $billingCycle === 'yearly' ? now()->addYear() : now()->addMonth();

            $sub = Subscription::query()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'billing_cycle' => $billingCycle,
                'status' => Subscription::STATUS_ACTIVE,
                'amount' => $amount,
                'currency' => $plan->currency,
                'starts_at' => now(),
                'ends_at' => $endsAt,
            ]);

            if ($payment) {
                $payment->update([
                    'subscription_id' => $sub->id,
                    'status' => 'paid',
                    'paid_at' => $payment->paid_at ?? now(),
                ]);
            }

            $tenant->update([
                'plan_id' => $plan->id,
                'status' => Tenant::STATUS_ACTIVE,
                'suspended_at' => null,
            ]);

            $this->recordHistory($sub, $tenant, 'activated', $fromPlanId, $plan->id, $fromStatus, Subscription::STATUS_ACTIVE, "Activated {$billingCycle} subscription");

            return $sub;
        });
    }

    public function changePlan(Tenant $tenant, Plan $newPlan, string $billingCycle = 'monthly'): Subscription
    {
        return $this->activatePaidSubscription($tenant, $newPlan, $billingCycle);
    }

    public function extend(Tenant $tenant, int $days, ?string $note = null): Subscription
    {
        return DB::transaction(function () use ($tenant, $days, $note): Subscription {
            $sub = $tenant->activeSubscription;
            if (! $sub) {
                $plan = $tenant->plan ?? Plan::query()->where('is_active', true)->orderBy('sort_order')->firstOrFail();

                return $this->startTrial($tenant, $plan, $days);
            }

            $base = $sub->ends_at && $sub->ends_at->isFuture() ? $sub->ends_at : now();
            $fromStatus = $sub->status;

            $sub->update([
                'ends_at' => $base->copy()->addDays($days),
                'status' => Subscription::STATUS_ACTIVE,
                'grace_ends_at' => null,
            ]);

            $tenant->update(['status' => Tenant::STATUS_ACTIVE, 'suspended_at' => null]);

            $this->recordHistory($sub, $tenant, 'extended', $sub->plan_id, $sub->plan_id, $fromStatus, Subscription::STATUS_ACTIVE, $note ?? "Extended by {$days} days");

            return $sub->fresh();
        });
    }

    public function cancel(Tenant $tenant, ?string $reason = null): ?Subscription
    {
        return DB::transaction(function () use ($tenant, $reason): ?Subscription {
            $sub = $tenant->activeSubscription;
            if (! $sub || $sub->status === Subscription::STATUS_CANCELLED) {
                return $sub;
            }

            $fromStatus = $sub->status;
            $sub->update([
                'status' => Subscription::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ]);

            $this->recordHistory($sub, $tenant, 'cancelled', $sub->plan_id, $sub->plan_id, $fromStatus, Subscription::STATUS_CANCELLED, $reason ?? 'Cancelled');

            return $sub->fresh();
        });
    }

    public function suspendTenant(Tenant $tenant, ?string $reason = null): void
    {
        DB::transaction(function () use ($tenant, $reason): void {
            $tenant->update(['status' => Tenant::STATUS_SUSPENDED, 'suspended_at' => now()]);
            $sub = $tenant->activeSubscription;
            if ($sub && $sub->status !== Subscription::STATUS_SUSPENDED) {
                $fromStatus = $sub->status;
                $sub->update(['status' => Subscription::STATUS_SUSPENDED]);
                $this->recordHistory($sub, $tenant, 'suspended', $sub->plan_id, $sub->plan_id, $fromStatus, Subscription::STATUS_SUSPENDED, $reason ?? 'Tenant suspended');
            }
        });
    }

    public function reactivateTenant(Tenant $tenant): void
    {
        DB::transaction(function () use ($tenant): void {
            $tenant->update(['status' => Tenant::STATUS_ACTIVE, 'suspended_at' => null]);
            $sub = $tenant->activeSubscription;
            if ($sub && in_array($sub->status, [Subscription::STATUS_SUSPENDED, Subscription::STATUS_PAST_DUE], true)) {
                $fromStatus = $sub->status;
                $sub->update(['status' => Subscription::STATUS_ACTIVE]);
                $this->recordHistory($sub, $tenant, 'reactivated', $sub->plan_id, $sub->plan_id, $fromStatus, Subscription::STATUS_ACTIVE, 'Tenant reactivated');
            }
        });
    }

    /**
     * Idempotent lifecycle processor for trials, expirations, and grace periods.
     *
     * @return array{trials_expired: int, moved_to_grace: int, suspended: int}
     */
    public function processLifecycle(): array
    {
        $graceDays = max(1, (int) config('saas.grace_days', 7));
        $counts = ['trials_expired' => 0, 'moved_to_grace' => 0, 'suspended' => 0];

        // 1. Expire finished trials
        Subscription::query()
            ->where('status', Subscription::STATUS_TRIALING)
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', now())
            ->with('tenant')
            ->chunkById(100, function ($subs) use (&$counts): void {
                foreach ($subs as $sub) {
                    DB::transaction(function () use ($sub, &$counts): void {
                        $sub->update(['status' => Subscription::STATUS_EXPIRED]);
                        $sub->tenant?->update(['status' => Tenant::STATUS_EXPIRED]);
                        $this->recordHistory($sub, $sub->tenant, 'trial_expired', $sub->plan_id, $sub->plan_id, Subscription::STATUS_TRIALING, Subscription::STATUS_EXPIRED, 'Trial period ended');
                        $counts['trials_expired']++;
                    });
                }
            });

        // 2. Move finished active subscriptions into grace period
        Subscription::query()
            ->where('status', Subscription::STATUS_ACTIVE)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->with('tenant')
            ->chunkById(100, function ($subs) use ($graceDays, &$counts): void {
                foreach ($subs as $sub) {
                    DB::transaction(function () use ($sub, $graceDays, &$counts): void {
                        $graceEnd = now()->addDays($graceDays);
                        $sub->update([
                            'status' => Subscription::STATUS_PAST_DUE,
                            'grace_ends_at' => $graceEnd,
                        ]);
                        $this->recordHistory($sub, $sub->tenant, 'grace_started', $sub->plan_id, $sub->plan_id, Subscription::STATUS_ACTIVE, Subscription::STATUS_PAST_DUE, "Entered {$graceDays}-day grace period");
                        $counts['moved_to_grace']++;
                    });
                }
            });

        // 3. Suspend past_due subscriptions whose grace period expired
        Subscription::query()
            ->where('status', Subscription::STATUS_PAST_DUE)
            ->whereNotNull('grace_ends_at')
            ->where('grace_ends_at', '<=', now())
            ->with('tenant')
            ->chunkById(100, function ($subs) use (&$counts): void {
                foreach ($subs as $sub) {
                    DB::transaction(function () use ($sub, &$counts): void {
                        $sub->update(['status' => Subscription::STATUS_SUSPENDED]);
                        $sub->tenant?->update(['status' => Tenant::STATUS_EXPIRED]);
                        $this->recordHistory($sub, $sub->tenant, 'grace_expired', $sub->plan_id, $sub->plan_id, Subscription::STATUS_PAST_DUE, Subscription::STATUS_SUSPENDED, 'Grace period expired');
                        $counts['suspended']++;
                    });
                }
            });

        return $counts;
    }

    private function recordHistory(
        Subscription $sub,
        ?Tenant $tenant,
        string $event,
        ?int $fromPlanId,
        ?int $toPlanId,
        ?string $fromStatus,
        ?string $toStatus,
        string $note,
    ): void {
        if (! $tenant) {
            return;
        }

        SubscriptionHistory::query()->create([
            'subscription_id' => $sub->id,
            'tenant_id' => $tenant->id,
            'event' => $event,
            'from_plan_id' => $fromPlanId,
            'to_plan_id' => $toPlanId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
