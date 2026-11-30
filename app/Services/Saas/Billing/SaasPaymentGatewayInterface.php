<?php

namespace App\Services\Saas\Billing;

use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;

interface SaasPaymentGatewayInterface
{
    public function driver(): string;

    /**
     * Initiate a payment/checkout record for a tenant subscription.
     *
     * @return array{status: string, reference: string|null, checkout_url: string|null, meta: array<string, mixed>}
     */
    public function initiateCheckout(Tenant $tenant, Plan $plan, SubscriptionPayment $payment, string $billingCycle): array;
}
