<?php

use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('resolves tenant by subdomain and verified custom domain and blocks unknown or suspended tenants', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
        'saas.allow_custom_domains' => true,
    ]);

    $plan = Plan::create([
        'name' => 'Starter',
        'slug' => 'starter',
        'monthly_price' => 199,
        'yearly_price' => 1990,
        'trial_days' => 14,
    ]);
    PlanFeature::create(['plan_id' => $plan->id, 'key' => 'max_products', 'value' => '100']);

    $activeTenant = Tenant::create([
        'name' => 'Alpha Store',
        'slug' => 'alpha',
        'subdomain' => 'alpha',
        'plan_id' => $plan->id,
        'status' => Tenant::STATUS_ACTIVE,
    ]);

    TenantDomain::create([
        'tenant_id' => $activeTenant->id,
        'domain' => 'shop.alpha.com',
        'is_verified' => true,
        'is_primary' => true,
        'verified_at' => now(),
    ]);

    $suspendedTenant = Tenant::create([
        'name' => 'Suspended Store',
        'slug' => 'blocked',
        'subdomain' => 'blocked',
        'plan_id' => $plan->id,
        'status' => Tenant::STATUS_SUSPENDED,
    ]);

    // Subdomain resolution succeeds
    $this->get('http://alpha.sannafly.test/')->assertOk();
    expect(app(TenantContext::class)->id())->toBe($activeTenant->id);

    // Verified custom domain resolution succeeds
    $this->get('http://shop.alpha.com/')->assertOk();
    expect(app(TenantContext::class)->id())->toBe($activeTenant->id);

    // Unknown tenant returns 404
    $this->get('http://unknown-store.sannafly.test/')->assertNotFound();

    // Suspended tenant returns 503
    $this->get('http://blocked.sannafly.test/')->assertStatus(503);
});
