<?php

use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\SaasPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('blocks non-super-admin users from super-admin routes', function (): void {
    $tenant = Tenant::create(['name' => 'Merchant', 'slug' => 'merchant', 'subdomain' => 'merchant', 'status' => 'active']);
    $merchantUser = User::factory()->create(['tenant_id' => $tenant->id, 'is_super_admin' => false, 'status' => 'active']);

    $this->get('/super-admin')->assertRedirect('/super-admin/login');
    $this->actingAs($merchantUser)->get('/super-admin')->assertForbidden();
    $this->actingAs($merchantUser)->get('/super-admin/tenants')->assertForbidden();
    $this->actingAs($merchantUser)->post('/super-admin/plans', [])->assertForbidden();
});

it('allows platform super admin to manage tenants, plans, billing approvals, and platform settings', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
    ]);
    $this->seed(SaasPlansSeeder::class);

    $superAdmin = User::factory()->create([
        'tenant_id' => null,
        'is_super_admin' => true,
        'status' => 'active',
    ]);

    $starter = Plan::query()->where('slug', 'starter')->firstOrFail();
    $growth = Plan::query()->where('slug', 'growth')->firstOrFail();

    // Dashboard & listing pages
    $this->actingAs($superAdmin)->get('/super-admin')->assertOk();
    $this->actingAs($superAdmin)->get('/super-admin/tenants')->assertOk();
    $this->actingAs($superAdmin)->get('/super-admin/plans')->assertOk();
    $this->actingAs($superAdmin)->get('/super-admin/billing')->assertOk();
    $this->actingAs($superAdmin)->get('/super-admin/settings')->assertOk();

    // Create tenant
    $createResp = $this->actingAs($superAdmin)->post('/super-admin/tenants', [
        'name' => 'Oasis Store',
        'subdomain' => 'oasis',
        'plan_id' => $starter->id,
        'owner_name' => 'Oasis Owner',
        'owner_email' => 'owner@oasis.test',
        'owner_password' => 'StrongPass123!',
        'trial_days' => 14,
    ]);

    $tenant = Tenant::query()->where('subdomain', 'oasis')->firstOrFail();
    $createResp->assertRedirect("/super-admin/tenants/{$tenant->id}");
    expect($tenant->status)->toBe('active')
        ->and($tenant->owner_user_id)->not->toBeNull();

    // Suspend, activate, change plan, extend
    $this->actingAs($superAdmin)->post("/super-admin/tenants/{$tenant->id}/suspend")->assertRedirect();
    expect($tenant->fresh()->status)->toBe('suspended');

    $this->actingAs($superAdmin)->post("/super-admin/tenants/{$tenant->id}/activate")->assertRedirect();
    expect($tenant->fresh()->status)->toBe('active');

    $this->actingAs($superAdmin)->post("/super-admin/tenants/{$tenant->id}/change-plan", [
        'plan_id' => $growth->id,
        'billing_cycle' => 'yearly',
    ])->assertRedirect();
    expect($tenant->fresh()->plan_id)->toBe($growth->id);

    $this->actingAs($superAdmin)->post("/super-admin/tenants/{$tenant->id}/extend", ['days' => 30])->assertRedirect();

    // Create plan
    $this->actingAs($superAdmin)->post('/super-admin/plans', [
        'name' => 'VIP',
        'name_ar' => 'في أي بي',
        'slug' => 'vip',
        'monthly_price' => 1499,
        'yearly_price' => 14990,
        'currency' => 'EGP',
        'trial_days' => 7,
        'is_active' => true,
        'sort_order' => 4,
        'features' => ['max_products' => '-1'],
    ])->assertRedirect();
    expect(Plan::query()->where('slug', 'vip')->exists())->toBeTrue();

    // Approve pending subscription payment
    $payment = SubscriptionPayment::create([
        'tenant_id' => $tenant->id,
        'plan_id' => $growth->id,
        'amount' => 499,
        'currency' => 'EGP',
        'gateway' => 'manual_bank',
        'status' => 'pending',
        'payload' => ['billing_cycle' => 'monthly'],
    ]);

    $this->actingAs($superAdmin)->post("/super-admin/billing/{$payment->id}/approve")->assertRedirect();
    expect($payment->fresh()->status)->toBe('paid')
        ->and($tenant->fresh()->activeSubscription->status)->toBe('active');

    // Update platform settings
    $this->actingAs($superAdmin)->post('/super-admin/settings', [
        'platform_name' => 'Sannafly Cloud Pro',
        'support_email' => 'support@sannafly.test',
        'default_trial_days' => 14,
        'grace_days' => 5,
        'manual_bank_instructions' => 'IBAN EG000123456',
    ])->assertRedirect();
});
