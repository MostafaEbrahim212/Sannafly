<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\SubscriptionPayment;
use App\Services\Saas\Billing\SaasBillingService;
use App\Services\Saas\QuotaService;
use App\Services\Saas\SubscriptionService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly QuotaService $quotas,
        private readonly SubscriptionService $subscriptions,
        private readonly SaasBillingService $billing,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if(! $tenant, 404, 'Tenant context required.');

        $tenant->load(['plan.features', 'activeSubscription']);

        $manualInstructions = Setting::withoutTenantScope()
            ->whereNull('tenant_id')
            ->where('key', 'saas_manual_bank_instructions')
            ->value('value');

        return Inertia::render('Admin/Subscription/Index', [
            'tenant' => $tenant,
            'usage' => $this->quotas->usageSummary($tenant),
            'plans' => Plan::query()->where('is_active', true)->with('features')->orderBy('sort_order')->get(),
            'payments' => SubscriptionPayment::query()->where('tenant_id', $tenant->id)->with('plan:id,name,name_ar')->latest()->limit(15)->get(),
            'manualBankInstructions' => $manualInstructions ?? '',
        ]);
    }

    public function requestUpgrade(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if(! $tenant, 404);

        $data = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
            'gateway' => ['nullable', Rule::in(['manual_bank', 'paymob', 'stripe', 'fawry'])],
        ]);

        $plan = Plan::query()->findOrFail($data['plan_id']);
        $payment = $this->billing->createCheckout(
            $tenant,
            $plan,
            $data['billing_cycle'],
            $data['gateway'] ?? 'manual_bank'
        );

        return back()->with('success', __('Upgrade request submitted (Ref: :ref). Subscription activates once payment is verified.', ['ref' => $payment->transaction_reference]));
    }

    public function cancel(): RedirectResponse
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if(! $tenant, 404);

        $this->subscriptions->cancel($tenant);

        return back()->with('success', __('Subscription cancelled.'));
    }
}
