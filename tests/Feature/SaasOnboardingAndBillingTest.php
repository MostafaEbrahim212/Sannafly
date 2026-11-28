<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingZone;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\ThemePreset;
use App\Models\User;
use App\Services\Saas\Billing\SaasBillingService;
use App\Services\Tenancy\TenantContext;
use Database\Seeders\SaasPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders pricing and registration pages and provisions a new tenant atomically', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
    ]);
    $this->seed(SaasPlansSeeder::class);

    $starter = Plan::query()->where('slug', 'starter')->firstOrFail();

    $this->get('/saas/pricing')->assertOk();
    $this->get('/saas/register?plan=starter')->assertOk();

    // Reserved subdomain is rejected
    $this->post('/saas/register', [
        'store_name' => 'Admin Store',
        'subdomain' => 'admin',
        'owner_name' => 'Hacker',
        'owner_email' => 'h@test.com',
        'owner_password' => 'StrongPass123!',
        'plan_id' => $starter->id,
    ])->assertSessionHasErrors('subdomain');

    // Valid registration creates tenant, domain, owner user, default settings, COD method, and trial
    $resp = $this->post('/saas/register', [
        'store_name' => 'Nile Crafts',
        'subdomain' => 'nile-crafts',
        'owner_name' => 'Salma',
        'owner_email' => 'salma@nilecrafts.test',
        'owner_password' => 'StrongPass123!',
        'plan_id' => $starter->id,
        'currency' => 'EGP',
        'locale' => 'ar',
    ]);

    $resp->assertRedirect('/admin');
    $this->assertAuthenticated();

    $tenant = Tenant::query()->where('subdomain', 'nile-crafts')->firstOrFail();
    expect($tenant->status)->toBe('active')
        ->and($tenant->plan_id)->toBe($starter->id)
        ->and(TenantDomain::query()->where('tenant_id', $tenant->id)->where('domain', 'nile-crafts.sannafly.test')->exists())->toBeTrue();

    app(TenantContext::class)->runForTenant($tenant, function (): void {
        expect(User::query()->count())->toBe(1)
            ->and(Setting::query()->where('key', 'site_name')->value('value'))->toBe('Nile Crafts')
            ->and(PaymentMethod::query()->where('code', 'cod')->exists())->toBeTrue()
            ->and(Category::query()->count())->toBe(4)
            ->and(Brand::query()->count())->toBe(3)
            ->and(ThemePreset::query()->count())->toBe(3)
            ->and(ShippingZone::query()->count())->toBe(2)
            ->and(Coupon::query()->where('code', 'WELCOME10')->exists())->toBeTrue()
            ->and(Product::query()->count())->toBe(0);
    });
});

it('verifies webhook signatures, enforces idempotency, and only activates paid subscriptions', function (): void {
    config([
        'saas.mode' => true,
        'saas.webhooks.stripe.secret' => 'whsec_test_secret_123',
    ]);
    $this->seed(SaasPlansSeeder::class);

    $growth = Plan::query()->where('slug', 'growth')->firstOrFail();
    $tenant = Tenant::create([
        'name' => 'Webhook Store',
        'slug' => 'webhook-store',
        'subdomain' => 'webhook-store',
        'status' => 'pending',
    ]);

    $payment = app(SaasBillingService::class)->createCheckout($tenant, $growth, 'monthly', 'stripe');
    expect($payment->status)->toBe('pending');

    $payload = ['transaction_id' => $payment->transaction_reference, 'status' => 'paid'];
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);
    $validSig = hash_hmac('sha256', $raw, 'whsec_test_secret_123');

    // Forged signature is rejected with 403 and does NOT activate subscription
    $this->postJson('/saas/webhooks/stripe', $payload, ['X-Saas-Signature' => 'forged'])
        ->assertForbidden();
    expect($payment->fresh()->status)->toBe('pending')
        ->and($tenant->fresh()->status)->toBe('pending');

    // Valid signature activates subscription
    $okResp = $this->postJson('/saas/webhooks/stripe', $payload, ['X-Saas-Signature' => $validSig]);
    expect($okResp->status())->toBe(200, $okResp->content());
    $okResp->assertJson(['ok' => true, 'status' => 'paid']);

    expect($payment->fresh()->status)->toBe('paid')
        ->and($tenant->fresh()->status)->toBe('active')
        ->and($tenant->fresh()->plan_id)->toBe($growth->id)
        ->and($tenant->fresh()->activeSubscription->status)->toBe('active');

    // Replay is idempotent
    $this->postJson('/saas/webhooks/stripe', $payload, ['X-Saas-Signature' => $validSig])
        ->assertOk()
        ->assertJson(['ok' => true, 'status' => 'paid']);

    expect(SubscriptionPayment::query()->where('tenant_id', $tenant->id)->count())->toBe(1);
});
