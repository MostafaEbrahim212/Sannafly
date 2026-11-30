<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\Saas\QuotaService;
use App\Services\Saas\SubscriptionService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly QuotaService $quotas,
    ) {}

    public function index(Request $request): Response
    {
        $query = Tenant::query()->with(['plan:id,name,name_ar,slug', 'activeSubscription:id,tenant_id,status,billing_cycle,ends_at,trial_ends_at']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('subdomain', 'like', "%{$search}%")
                    ->orWhere('custom_domain', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($planId = $request->integer('plan_id')) {
            $query->where('plan_id', $planId);
        }

        return Inertia::render('SuperAdmin/Tenants/Index', [
            'tenants' => $query->latest()->paginate(20)->withQueryString(),
            'plans' => Plan::query()->orderBy('sort_order')->get(['id', 'name', 'name_ar', 'slug', 'monthly_price', 'currency']),
            'filters' => $request->only(['search', 'status', 'plan_id']),
        ]);
    }

    public function show(Tenant $tenant): Response
    {
        $tenant->load([
            'plan.features',
            'owner:id,tenant_id,name,email',
            'domains',
            'activeSubscription',
            'subscriptionHistories' => fn ($q) => $q->with(['fromPlan:id,name,name_ar', 'toPlan:id,name,name_ar'])->latest()->limit(15),
            'payments' => fn ($q) => $q->with('plan:id,name,name_ar')->latest()->limit(15),
        ]);

        return Inertia::render('SuperAdmin/Tenants/Show', [
            'tenant' => $tenant,
            'usage' => $this->quotas->usageSummary($tenant),
            'plans' => Plan::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'name_ar', 'slug', 'monthly_price', 'yearly_price', 'currency']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subdomain' => ['required', 'string', 'max:63', 'alpha_dash', Rule::unique('tenants', 'subdomain')],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255'],
            'owner_password' => ['required', 'string', 'min:8'],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        $plan = Plan::query()->findOrFail($data['plan_id']);
        $subdomain = Str::lower($data['subdomain']);

        $tenant = DB::transaction(function () use ($data, $plan, $subdomain): Tenant {
            $tenant = Tenant::query()->create([
                'name' => $data['name'],
                'slug' => $subdomain,
                'subdomain' => $subdomain,
                'plan_id' => $plan->id,
                'status' => Tenant::STATUS_PENDING,
                'currency' => $plan->currency ?? 'EGP',
                'locale' => 'ar',
            ]);

            $platformDomain = (string) config('saas.platform_domain', 'localhost');
            TenantDomain::query()->create([
                'tenant_id' => $tenant->id,
                'domain' => "{$subdomain}.{$platformDomain}",
                'type' => 'subdomain',
                'is_primary' => true,
                'is_verified' => true,
                'verified_at' => now(),
            ]);

            app(TenantContext::class)->runForTenant($tenant, function () use ($data, $tenant): void {
                $role = Role::query()->firstOrCreate(
                    ['slug' => 'super-admin'],
                    ['name' => 'Super Admin', 'description' => 'Store Owner']
                );

                $owner = User::query()->create([
                    'name' => $data['owner_name'],
                    'email' => $data['owner_email'],
                    'password' => Hash::make($data['owner_password']),
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);
                $owner->roles()->sync([$role->id]);
                $tenant->update(['owner_user_id' => $owner->id]);
            });

            $trialDays = array_key_exists('trial_days', $data) && $data['trial_days'] !== null
                ? (int) $data['trial_days']
                : (int) ($plan->trial_days ?? config('saas.trial_days', 14));

            if ($trialDays > 0) {
                $this->subscriptions->startTrial($tenant, $plan, $trialDays);
            } else {
                $this->subscriptions->activatePaidSubscription($tenant, $plan, 'monthly');
            }

            return $tenant;
        });

        return redirect()->route('super-admin.tenants.show', $tenant)->with('success', __('Tenant created successfully.'));
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'custom_domain' => ['nullable', 'string', 'max:255', Rule::unique('tenants', 'custom_domain')->ignore($tenant->id)],
            'status' => ['required', Rule::in([
                Tenant::STATUS_ACTIVE,
                Tenant::STATUS_PENDING,
                Tenant::STATUS_SUSPENDED,
                Tenant::STATUS_EXPIRED,
                Tenant::STATUS_ARCHIVED,
            ])],
        ]);

        $tenant->update($data);

        return back()->with('success', __('Tenant updated successfully.'));
    }

    public function suspend(Request $request, Tenant $tenant): RedirectResponse
    {
        $reason = $request->string('reason')->trim()->toString() ?: 'Suspended by Super Admin';
        $this->subscriptions->suspendTenant($tenant, $reason);

        return back()->with('success', __('Tenant suspended.'));
    }

    public function activate(Tenant $tenant): RedirectResponse
    {
        $this->subscriptions->reactivateTenant($tenant);

        return back()->with('success', __('Tenant activated.'));
    }

    public function archive(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => Tenant::STATUS_ARCHIVED]);

        return back()->with('success', __('Tenant archived.'));
    }

    public function changePlan(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
        ]);

        $plan = Plan::query()->findOrFail($data['plan_id']);
        $this->subscriptions->changePlan($tenant, $plan, $data['billing_cycle']);
        $this->quotas->forgetUsage($tenant);

        return back()->with('success', __('Tenant plan updated.'));
    }

    public function extend(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:3650'],
        ]);

        $this->subscriptions->extend($tenant, (int) $data['days']);

        return back()->with('success', __('Subscription extended successfully.'));
    }
}
