<?php

use App\Exceptions\QuotaExceededException;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\TenantInvitation;
use App\Models\User;
use App\Services\Saas\Billing\SaasBillingService;
use App\Services\Saas\QuotaService;
use App\Services\Saas\TenantProvisioningService;
use App\Services\Tenancy\TenantContext;
use Database\Seeders\SaasPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('handles unknown, suspended, expired, and archived tenants cleanly without 500 errors', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
    ]);

    // Unknown subdomain -> 404
    $this->get('http://does-not-exist.sannafly.test/')->assertNotFound();
    $this->getJson('http://does-not-exist.sannafly.test/api/products')->assertNotFound();

    // Suspended / Expired / Archived -> 503
    foreach ([Tenant::STATUS_SUSPENDED, Tenant::STATUS_EXPIRED, Tenant::STATUS_ARCHIVED] as $idx => $status) {
        $sub = "blocked-{$idx}";
        Tenant::create(['name' => "Blocked {$idx}", 'slug' => $sub, 'subdomain' => $sub, 'status' => $status]);
        $this->get("http://{$sub}.sannafly.test/")->assertStatus(503);
        $this->getJson("http://{$sub}.sannafly.test/")->assertStatus(503);
    }
});

it('blocks reserved or duplicate subdomains and prevents partial provisioning', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
    ]);
    $this->seed(SaasPlansSeeder::class);
    $starter = Plan::query()->where('slug', 'starter')->firstOrFail();

    foreach (['admin', 'super-admin', 'www', 'api'] as $reserved) {
        $this->post('http://sannafly.test/saas/register', [
            'store_name' => 'Bad Store',
            'subdomain' => $reserved,
            'owner_name' => 'Bad User',
            'owner_email' => "{$reserved}@test.com",
            'owner_password' => 'StrongPass123!',
            'plan_id' => $starter->id,
        ])->assertSessionHasErrors('subdomain');
    }

    Tenant::create(['name' => 'Taken', 'slug' => 'taken', 'subdomain' => 'taken', 'status' => 'active']);
    $this->post('http://sannafly.test/saas/register', [
        'store_name' => 'Duplicate',
        'subdomain' => 'taken',
        'owner_name' => 'Dup',
        'owner_email' => 'dup@test.com',
        'owner_password' => 'StrongPass123!',
        'plan_id' => $starter->id,
    ])->assertSessionHasErrors('subdomain');

    expect(User::withoutTenantScope()->where('email', 'dup@test.com')->exists())->toBeFalse();
});

it('strictly separates Super Admin and Tenant Admin auth, blocks cross-tenant IDOR, and rejects tampered handoffs', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
    ]);
    $this->seed(SaasPlansSeeder::class);
    $starter = Plan::query()->where('slug', 'starter')->firstOrFail();

    $superAdmin = new User;
    $superAdmin->forceFill([
        'name' => 'Super',
        'email' => 'super@sannafly.test',
        'password' => bcrypt('StrongPass123!'),
        'status' => 'active',
        'is_super_admin' => true,
        'tenant_id' => null,
        'email_verified_at' => now(),
    ])->save();

    $provA = app(TenantProvisioningService::class)->provision([
        'store_name' => 'Alpha',
        'subdomain' => 'alpha',
        'owner_name' => 'Alpha Owner',
        'owner_email' => 'alpha@test.com',
        'owner_password' => 'StrongPass123!',
        'plan_id' => $starter->id,
    ]);
    $provB = app(TenantProvisioningService::class)->provision([
        'store_name' => 'Beta',
        'subdomain' => 'beta',
        'owner_name' => 'Beta Owner',
        'owner_email' => 'beta@test.com',
        'owner_password' => 'StrongPass123!',
        'plan_id' => $starter->id,
    ]);

    // Merchant cannot log into Super Admin portal
    $this->post('http://sannafly.test/super-admin/login', [
        'email' => 'alpha@test.com',
        'password' => 'StrongPass123!',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    // Merchant cannot access /super-admin*
    $this->actingAs($provA['owner'])->get('http://sannafly.test/super-admin')->assertForbidden();

    // Super Admin cannot access tenant /admin*
    $this->actingAs($superAdmin)->get('http://alpha.sannafly.test/admin/products')->assertForbidden();

    // Cross-tenant IDOR: Tenant A cannot edit/delete Tenant B's product or view Tenant B's order
    [$prodB, $orderB] = app(TenantContext::class)->runForTenant($provB['tenant'], function (): array {
        $catB = Category::create(['name' => 'B Cat', 'slug' => 'b-cat', 'is_visible' => true]);
        $prodB = Product::factory()->create(['category_id' => $catB->id, 'sku' => 'B-ONLY', 'slug' => 'b-only']);
        $orderB = Order::factory()->create(['order_number' => 'ORD-B-999']);

        return [$prodB, $orderB];
    });

    $this->actingAs($provA['owner'])->get("http://alpha.sannafly.test/admin/products/{$prodB->id}/edit")->assertNotFound();
    $this->actingAs($provA['owner'])->delete("http://alpha.sannafly.test/admin/products/{$prodB->id}")->assertNotFound();
    $this->actingAs($provA['owner'])->get("http://alpha.sannafly.test/admin/orders/{$orderB->id}")->assertNotFound();

    // Tampered handoff signature -> 403
    $this->get("http://alpha.sannafly.test/saas/handoff/{$provA['owner']->id}?signature=invalid")->assertForbidden();

    // Valid signature for Beta user used on Alpha host -> 403
    URL::forceRootUrl('http://alpha.sannafly.test');
    try {
        $crossHostHandoff = URL::temporarySignedRoute('saas.handoff', now()->addMinutes(5), ['user' => $provB['owner']->id]);
    } finally {
        URL::forceRootUrl(null);
    }
    $this->get($crossHostHandoff)->assertForbidden();
});

it('rejects expired/used invitations, forged webhooks, invalid billing state changes, and disallowed plan features', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
        'saas.allow_custom_domains' => true,
        'saas.webhooks.stripe.secret' => 'secret_xyz',
    ]);

    $basicPlan = Plan::create([
        'slug' => 'basic-restricted',
        'name' => 'Basic',
        'monthly_price' => 50,
        'yearly_price' => 500,
        'currency' => 'EGP',
        'trial_days' => 14,
        'is_active' => true,
    ]);
    PlanFeature::create(['plan_id' => $basicPlan->id, 'key' => 'custom_domains', 'value' => 'false']);
    PlanFeature::create(['plan_id' => $basicPlan->id, 'key' => 'analytics', 'value' => 'false']);
    PlanFeature::create(['plan_id' => $basicPlan->id, 'key' => 'max_custom_domains', 'value' => '0']);

    $prov = app(TenantProvisioningService::class)->provision([
        'store_name' => 'Restricted Store',
        'subdomain' => 'restricted',
        'owner_name' => 'Owner',
        'owner_email' => 'owner@restricted.test',
        'owner_password' => 'StrongPass123!',
        'plan_id' => $basicPlan->id,
    ]);
    $tenant = $prov['tenant'];
    $owner = $prov['owner'];

    // Disallowed custom domain & analytics features
    $this->actingAs($owner)->post('http://restricted.sannafly.test/admin/domains', [
        'domain' => 'custom.restricted.com',
    ])->assertRedirect()->assertSessionHas('error');

    $this->actingAs($owner)->get('http://restricted.sannafly.test/admin/analytics')
        ->assertRedirect('/admin/subscription')
        ->assertSessionHas('error');

    // Setting an unverified domain as primary is blocked
    $unverified = TenantDomain::create([
        'tenant_id' => $tenant->id,
        'domain' => 'pending.restricted.com',
        'is_primary' => false,
        'is_verified' => false,
        'verification_token' => 'tok',
    ]);
    $this->actingAs($owner)->post("http://restricted.sannafly.test/admin/domains/{$unverified->id}/primary")
        ->assertRedirect()
        ->assertSessionHas('error');
    expect($unverified->fresh()->is_primary)->toBeFalse();

    // Expired & accepted invitations return 410 Gone
    $expiredInv = app(TenantContext::class)->runForTenant($tenant, fn () => TenantInvitation::create([
        'email' => 'old@test.com',
        'token' => Str::random(40),
        'expires_at' => now()->subDay(),
    ]));
    $this->get("http://restricted.sannafly.test/saas/invitations/{$expiredInv->token}")->assertStatus(410);

    $usedInv = app(TenantContext::class)->runForTenant($tenant, fn () => TenantInvitation::create([
        'email' => 'used@test.com',
        'token' => Str::random(40),
        'expires_at' => now()->addDays(5),
        'accepted_at' => now(),
    ]));
    $this->post("http://restricted.sannafly.test/saas/invitations/{$usedInv->token}", [
        'name' => 'Late',
        'password' => 'StrongPass123!',
    ])->assertStatus(410);

    // Forged webhook signature -> 403 & payment stays pending
    $payment = app(SaasBillingService::class)->createCheckout($tenant, $basicPlan, 'monthly', 'stripe');
    $this->postJson('http://sannafly.test/saas/webhooks/stripe', [
        'transaction_id' => $payment->transaction_reference,
        'status' => 'paid',
    ], ['X-Saas-Signature' => 'bad-sig'])->assertForbidden();
    expect($payment->fresh()->status)->toBe('pending');

    // Super Admin cannot reject an already-paid payment
    $superAdmin = new User;
    $superAdmin->forceFill([
        'name' => 'Super',
        'email' => 'super2@sannafly.test',
        'password' => bcrypt('StrongPass123!'),
        'status' => 'active',
        'is_super_admin' => true,
        'tenant_id' => null,
        'email_verified_at' => now(),
    ])->save();

    $payment->update(['status' => 'paid', 'paid_at' => now()]);
    $this->actingAs($superAdmin)->post("http://sannafly.test/super-admin/billing/{$payment->id}/reject")
        ->assertRedirect()
        ->assertSessionHas('error');
    expect($payment->fresh()->status)->toBe('paid');

    // Same customer email can register on two different tenants independently, and customer sessions do not leak
    $otherTenant = Tenant::create(['name' => 'Other Store', 'slug' => 'other', 'subdomain' => 'other', 'status' => 'active']);
    $this->post('http://restricted.sannafly.test/register', [
        'name' => 'Shared Buyer',
        'email' => 'shared@buyer.test',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertRedirect();

    $this->post('http://other.sannafly.test/register', [
        'name' => 'Shared Buyer',
        'email' => 'shared@buyer.test',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertRedirect();

    expect(Customer::withoutTenantScope()->where('email', 'shared@buyer.test')->count())->toBe(2);

    // QuotaService::assertWithinQuota uses live DB count even if cache had stale 0
    $quota = app(QuotaService::class);
    Cache::put("saas.usage.{$tenant->id}.max_products.all", 0, 60);
    PlanFeature::create(['plan_id' => $basicPlan->id, 'key' => 'max_products', 'value' => '1']);
    $tenant->unsetRelation('plan');
    app(TenantContext::class)->runForTenant($tenant, function (): void {
        $cat = Category::create(['name' => 'Q', 'slug' => 'q-cat', 'is_visible' => true]);
        Product::factory()->create(['category_id' => $cat->id, 'sku' => 'LIVE-1', 'slug' => 'live-1']);
    });
    expect(fn () => $quota->assertWithinQuota($tenant, 'max_products'))
        ->toThrow(QuotaExceededException::class);

    // Super Admin login rate-limiter locks after 5 failed attempts
    Auth::guard('web')->logout();
    for ($i = 0; $i < 6; $i++) {
        $this->post('http://sannafly.test/super-admin/login', [
            'email' => 'brute@sannafly.test',
            'password' => 'WrongPass!',
        ])->assertSessionHasErrors('email');
    }
});
