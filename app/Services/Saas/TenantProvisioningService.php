<?php

namespace App\Services\Saas;

use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TenantProvisioningService
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * Provision a complete tenant workspace atomically.
     *
     * @param  array{
     *     store_name: string,
     *     subdomain: string,
     *     owner_name: string,
     *     owner_email: string,
     *     owner_password: string,
     *     plan_id: int,
     *     currency?: string,
     *     locale?: string,
     *     trial_days?: int|null
     * }  $data
     * @return array{tenant: Tenant, owner: User}
     */
    public function provision(array $data): array
    {
        $subdomain = Str::lower(trim($data['subdomain']));
        $reserved = array_map('strtolower', (array) config('saas.reserved_subdomains', []));

        if (in_array($subdomain, $reserved, true)) {
            throw new InvalidArgumentException("Subdomain '{$subdomain}' is reserved.");
        }

        $plan = Plan::query()->where('is_active', true)->findOrFail($data['plan_id']);

        return DB::transaction(function () use ($data, $subdomain, $plan): array {
            $currency = $data['currency'] ?? ($plan->currency ?: 'EGP');
            $locale = $data['locale'] ?? 'ar';

            $tenant = Tenant::query()->create([
                'name' => trim($data['store_name']),
                'slug' => $subdomain,
                'subdomain' => $subdomain,
                'plan_id' => $plan->id,
                'status' => Tenant::STATUS_PENDING,
                'currency' => $currency,
                'locale' => $locale,
                'timezone' => 'Africa/Cairo',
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

            $owner = $this->tenantContext->runForTenant($tenant, function () use ($data, $tenant, $currency, $locale): User {
                $superRole = Role::query()->firstOrCreate(
                    ['slug' => 'super-admin'],
                    ['name' => 'Super Admin', 'description' => 'Store Owner with full privileges']
                );

                $owner = User::query()->create([
                    'name' => trim($data['owner_name']),
                    'email' => Str::lower(trim($data['owner_email'])),
                    'password' => Hash::make($data['owner_password']),
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);

                $owner->roles()->sync([$superRole->id]);
                $tenant->update(['owner_user_id' => $owner->id]);

                $defaultSettings = [
                    'site_name' => $tenant->name,
                    'site_name_ar' => $tenant->name,
                    'currency' => $currency,
                    'default_locale' => $locale,
                    'contact_email' => $owner->email,
                ];

                foreach ($defaultSettings as $key => $val) {
                    Setting::query()->updateOrCreate(
                        ['key' => $key],
                        ['value' => (string) $val, 'group' => 'general', 'type' => 'string', 'is_public' => true]
                    );
                }

                PaymentMethod::query()->firstOrCreate(
                    ['code' => 'cod'],
                    [
                        'name' => 'Cash on Delivery',
                        'name_ar' => 'الدفع عند الاستلام',
                        'driver' => 'cod',
                        'is_active' => true,
                        'sort_order' => 1,
                    ]
                );

                return $owner;
            });

            $trialDays = array_key_exists('trial_days', $data) && $data['trial_days'] !== null
                ? (int) $data['trial_days']
                : (int) ($plan->trial_days ?? config('saas.trial_days', 14));

            $this->subscriptions->startTrial($tenant, $plan, max(1, $trialDays));

            return ['tenant' => $tenant->fresh(), 'owner' => $owner];
        });
    }
}
