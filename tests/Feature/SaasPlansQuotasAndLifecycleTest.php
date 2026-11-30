<?php

use App\Exceptions\QuotaExceededException;
use App\Models\Category;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\Product;
use App\Models\Role;
use App\Models\SubscriptionHistory;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Saas\QuotaService;
use App\Services\Saas\SubscriptionService;
use App\Services\Tenancy\TenantContext;
use Database\Seeders\SaasPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds starter, growth, and enterprise plans idempotently', function (): void {
    $this->seed(SaasPlansSeeder::class);
    $this->seed(SaasPlansSeeder::class);

    expect(Plan::query()->count())->toBe(3);

    $starter = Plan::query()->where('slug', 'starter')->firstOrFail();
    $enterprise = Plan::query()->where('slug', 'enterprise')->firstOrFail();

    expect($starter->limitFor('max_products'))->toBe(50)
        ->and($starter->limitFor('max_orders_per_month'))->toBe(200)
        ->and($starter->limitFor('max_staff'))->toBe(2)
        ->and($enterprise->limitFor('max_products'))->toBe(-1)
        ->and($enterprise->limitFor('max_orders_per_month'))->toBe(-1)
        ->and($enterprise->limitFor('max_staff'))->toBe(-1);
});

it('enforces max_products, max_staff, and max_orders_per_month quotas at service and controller layers', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
    ]);

    $plan = Plan::create([
        'slug' => 'micro',
        'name' => 'Micro',
        'name_ar' => 'مايكرو',
        'monthly_price' => 99,
        'yearly_price' => 990,
        'currency' => 'EGP',
        'trial_days' => 14,
        'is_active' => true,
    ]);
    PlanFeature::create(['plan_id' => $plan->id, 'key' => 'max_products', 'value' => '1']);
    PlanFeature::create(['plan_id' => $plan->id, 'key' => 'max_staff', 'value' => '1']);
    PlanFeature::create(['plan_id' => $plan->id, 'key' => 'max_orders_per_month', 'value' => '1']);

    $tenant = Tenant::create([
        'name' => 'Quota Store',
        'slug' => 'quota-store',
        'subdomain' => 'quota-store',
        'plan_id' => $plan->id,
        'status' => 'active',
    ]);

    $context = app(TenantContext::class);
    $quota = app(QuotaService::class);

    // 1. Product quota via ProductController::store
    $admin = $context->runForTenant($tenant, function () {
        $role = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin', 'description' => 'Owner']);
        $perm = Permission::firstOrCreate(['slug' => 'products.create'], ['name' => 'Create Products', 'group' => 'products']);
        $userPerm = Permission::firstOrCreate(['slug' => 'users.create'], ['name' => 'Create Users', 'group' => 'users']);
        $role->permissions()->syncWithoutDetaching([$perm->id, $userPerm->id]);

        $u = User::factory()->create(['email' => 'owner@quota.test', 'status' => 'active']);
        $u->roles()->sync([$role->id]);

        $cat = Category::create(['name' => 'Default', 'slug' => 'default', 'is_visible' => true]);
        Product::factory()->create(['category_id' => $cat->id, 'sku' => 'Q-1', 'slug' => 'q-1']);

        return $u;
    });

    // Existing product = 1, staff = 1 -> both at limit 1/1
    expect($quota->canConsume($tenant, 'max_products'))->toBeFalse()
        ->and($quota->canConsume($tenant, 'max_staff'))->toBeFalse()
        ->and(fn () => $quota->assertWithinQuota($tenant, 'max_products'))
        ->toThrow(QuotaExceededException::class, 'Upgrade your plan');

    $host = 'http://quota-store.sannafly.test';

    $prodResp = $this->actingAs($admin)->post("{$host}/admin/products", [
        'name' => 'Blocked Product',
        'sku' => 'Q-2',
        'slug' => 'q-2',
        'status' => 'active',
        'base_price' => 100,
    ]);
    $prodResp->assertRedirect();
    $prodResp->assertSessionHas('error');
    expect(Product::withoutTenantScope()->where('tenant_id', $tenant->id)->count())->toBe(1);

    // 2. Staff quota via UserController::store
    $userResp = $this->actingAs($admin)->post("{$host}/admin/users", [
        'name' => 'Extra Staff',
        'email' => 'staff2@quota.test',
        'status' => 'active',
        'password' => 'StrongPass123!',
    ]);
    $userResp->assertRedirect();
    $userResp->assertSessionHas('error');
    expect(User::withoutTenantScope()->where('tenant_id', $tenant->id)->count())->toBe(1);

    // 3. Monthly orders quota via OrderService::placeOrder
    $context->runForTenant($tenant, function () use ($quota, $tenant) {
        $pm = PaymentMethod::create([
            'name' => 'COD',
            'code' => 'cod',
            'driver' => 'cod',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $product = Product::query()->firstOrFail();
        $product->update([
            'track_inventory' => false,
            'status' => 'published',
            'visibility' => 'public',
            'stock_status' => 'in_stock',
        ]);

        // First order succeeds
        $order = app(OrderService::class)->placeOrder(
            [
                'customer_name' => 'Buyer One',
                'customer_phone' => '01000000001',
                'delivery_type' => 'pickup',
            ],
            [['product_id' => $product->id, 'quantity' => 1]],
            $pm->id,
            'idem-1'
        );
        expect($order)->toBeInstanceOf(Order::class);

        // Second order in same month is blocked by QuotaExceededException
        expect(fn () => app(OrderService::class)->placeOrder(
            [
                'customer_name' => 'Buyer Two',
                'customer_phone' => '01000000002',
                'delivery_type' => 'pickup',
            ],
            [['product_id' => $product->id, 'quantity' => 1]],
            $pm->id,
            'idem-2'
        ))->toThrow(QuotaExceededException::class);

        expect(Order::query()->count())->toBe(1);

        // Unlimited plan lifts quota after cache forget
        $unlimited = Plan::create([
            'slug' => 'unlimited',
            'name' => 'Unlimited',
            'monthly_price' => 999,
            'yearly_price' => 9990,
            'currency' => 'EGP',
            'trial_days' => 14,
            'is_active' => true,
        ]);
        PlanFeature::create(['plan_id' => $unlimited->id, 'key' => 'max_products', 'value' => '-1']);
        PlanFeature::create(['plan_id' => $unlimited->id, 'key' => 'max_orders_per_month', 'value' => '-1']);
        $tenant->update(['plan_id' => $unlimited->id]);
        $tenant->unsetRelation('plan');
        $quota->forgetUsage($tenant);

        expect($quota->canConsume($tenant, 'max_products'))->toBeTrue()
            ->and($quota->canConsume($tenant, 'max_orders_per_month'))->toBeTrue();
    });
});

it('manages subscription lifecycle transitions, grace period, suspension, and command processing', function (): void {
    config(['saas.grace_days' => 3]);
    $this->seed(SaasPlansSeeder::class);

    $starter = Plan::query()->where('slug', 'starter')->firstOrFail();
    $growth = Plan::query()->where('slug', 'growth')->firstOrFail();

    $tenant = Tenant::create([
        'name' => 'Lifecycle Store',
        'slug' => 'lifecycle-store',
        'subdomain' => 'lifecycle-store',
        'status' => 'pending',
    ]);

    $service = app(SubscriptionService::class);

    // Start trial
    $sub = $service->startTrial($tenant, $starter, 14);
    $tenant->refresh();
    expect($sub->status)->toBe('trialing')
        ->and($tenant->status)->toBe('active')
        ->and($tenant->trial_ends_at)->not->toBeNull();

    // Activate paid subscription & change plan
    $sub = $service->activatePaidSubscription($tenant, $starter, 'monthly');
    expect($sub->status)->toBe('active')
        ->and($sub->billing_cycle)->toBe('monthly');

    $sub = $service->changePlan($tenant, $growth, 'yearly');
    $tenant->refresh();
    expect($tenant->plan_id)->toBe($growth->id)
        ->and($sub->billing_cycle)->toBe('yearly');

    // Simulate expired subscription inside grace period -> past_due
    $sub->update(['ends_at' => now()->subDay(), 'status' => 'active']);
    $tenant->update(['subscription_ends_at' => now()->subDay(), 'status' => 'active']);

    $stats1 = $service->processLifecycle();
    expect($stats1['moved_to_grace'])->toBe(1)
        ->and($stats1['suspended'])->toBe(0);
    expect($sub->fresh()->status)->toBe('past_due')
        ->and($tenant->fresh()->status)->toBe('active');

    // Simulate past grace period -> suspended subscription & expired tenant
    $sub->update(['grace_ends_at' => now()->subHour()]);

    $this->artisan('saas:process-subscriptions')->assertExitCode(0);
    expect($sub->fresh()->status)->toBe('suspended')
        ->and($tenant->fresh()->status)->toBe('expired');

    // Reactivate & extend
    $service->reactivateTenant($tenant);
    $service->extend($tenant->fresh(), 30);
    expect($tenant->fresh()->status)->toBe('active')
        ->and(SubscriptionHistory::query()->where('tenant_id', $tenant->id)->count())->toBeGreaterThanOrEqual(4);
});
