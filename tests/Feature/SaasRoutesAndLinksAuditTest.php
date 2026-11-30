<?php

use App\Models\Plan;
use App\Models\User;
use App\Services\Saas\TenantProvisioningService;
use Database\Seeders\SaasPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('verifies all platform, super-admin, tenant storefront, tenant admin, login, and locale routes work cleanly', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
    ]);
    $this->seed(SaasPlansSeeder::class);

    $starter = Plan::query()->where('slug', 'starter')->firstOrFail();

    $superAdmin = new User;
    $superAdmin->forceFill([
        'name' => 'Platform Super Admin',
        'email' => 'super@sannafly.test',
        'password' => bcrypt('StrongPass123!'),
        'status' => 'active',
        'is_super_admin' => true,
        'tenant_id' => null,
        'email_verified_at' => now(),
    ])->save();

    $provisioned = app(TenantProvisioningService::class)->provision([
        'store_name' => 'Sticky Store',
        'subdomain' => 'sticky',
        'owner_name' => 'Owner',
        'owner_email' => 'owner@sticky.test',
        'owner_password' => 'StrongPass123!',
        'plan_id' => $starter->id,
    ]);
    $owner = $provisioned['owner'];

    $root = 'http://sannafly.test';
    $store = 'http://sticky.sannafly.test';

    // 1. Platform root & public SaaS pages + locale switching
    $this->get("{$root}/")->assertOk();
    $this->get("{$root}/saas/pricing")->assertOk();
    $this->get("{$root}/saas/register")->assertOk();
    $this->get("{$root}/locale/ar")->assertRedirect();
    $this->get("{$root}/locale/en")->assertRedirect();

    // 2. Super Admin login & all Super Admin routes
    $this->get("{$root}/super-admin/login")->assertOk();
    $this->post("{$root}/super-admin/login", [
        'email' => 'super@sannafly.test',
        'password' => 'StrongPass123!',
    ])->assertRedirect('/super-admin');

    foreach ([
        '/super-admin',
        '/super-admin/tenants',
        '/super-admin/plans',
        '/super-admin/billing',
        '/super-admin/settings',
    ] as $path) {
        $this->actingAs($superAdmin)->get("{$root}{$path}")->assertOk();
    }

    $this->actingAs($superAdmin)->post("{$root}/super-admin/logout")->assertRedirect('/super-admin/login');

    // 3. Tenant Storefront routes + locale switching
    foreach ([
        '/',
        '/catalog',
        '/cart',
        '/about',
        '/contact',
        '/login',
        '/register',
        '/policies/privacy-policy',
        '/policies/terms',
        '/policies/refund-policy',
    ] as $path) {
        $this->get("{$store}{$path}")->assertOk();
    }
    $this->get("{$store}/locale/ar")->assertRedirect();
    $this->get("{$store}/locale/en")->assertRedirect();

    // 4. Tenant Admin routes on tenant subdomain
    $this->get("{$store}/admin/login")->assertOk();
    foreach ([
        '/admin',
        '/admin/setup',
        '/admin/products',
        '/admin/products/create',
        '/admin/categories',
        '/admin/brands',
        '/admin/attributes',
        '/admin/orders',
        '/admin/customers',
        '/admin/coupons',
        '/admin/shipping-zones',
        '/admin/payment-methods',
        '/admin/customizer',
        '/admin/customizer/themes',
        '/admin/policies',
        '/admin/settings',
        '/admin/subscription',
        '/admin/team/invitations',
        '/admin/users',
        '/admin/roles',
    ] as $path) {
        $this->actingAs($owner)->get("{$store}{$path}")->assertOk();
    }
});
