<?php

use App\Models\Plan;
use App\Models\Role;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\TenantInvitation;
use App\Models\User;
use App\Services\Saas\DnsVerifier;
use App\Services\Saas\SubscriptionService;
use App\Services\Tenancy\TenantContext;
use Database\Seeders\SaasPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('manages tenant subscription page, upgrade requests, team invitations, and custom domains', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
        'saas.allow_custom_domains' => true,
    ]);
    $this->seed(SaasPlansSeeder::class);

    $growth = Plan::query()->where('slug', 'growth')->firstOrFail();
    $enterprise = Plan::query()->where('slug', 'enterprise')->firstOrFail();

    $tenant = Tenant::create([
        'name' => 'Cedar Shop',
        'slug' => 'cedar',
        'subdomain' => 'cedar',
        'plan_id' => $growth->id,
        'status' => 'active',
    ]);
    app(SubscriptionService::class)->startTrial($tenant, $growth, 14);

    [$owner, $staffRole] = app(TenantContext::class)->runForTenant($tenant, function (): array {
        $superRole = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin']);
        $staffRole = Role::create(['name' => 'Staff', 'slug' => 'staff']);
        $owner = User::factory()->create(['email' => 'owner@cedar.test', 'status' => 'active']);
        $owner->roles()->sync([$superRole->id]);

        return [$owner, $staffRole];
    });

    $host = 'http://cedar.sannafly.test';

    // 1. Subscription view & upgrade request
    $this->actingAs($owner)->get("{$host}/admin/subscription")->assertOk();
    $this->actingAs($owner)->post("{$host}/admin/subscription/upgrade", [
        'plan_id' => $enterprise->id,
        'billing_cycle' => 'monthly',
        'gateway' => 'manual_bank',
    ])->assertRedirect();

    expect(SubscriptionPayment::query()->where('tenant_id', $tenant->id)->where('status', 'pending')->exists())->toBeTrue()
        ->and($tenant->fresh()->plan_id)->toBe($growth->id); // not activated until verified

    // 2. Team invitation flow
    $this->actingAs($owner)->get("{$host}/admin/team/invitations")->assertOk();
    $this->actingAs($owner)->post("{$host}/admin/team/invitations", [
        'email' => 'member@cedar.test',
        'role_id' => $staffRole->id,
    ])->assertRedirect();

    $invitation = TenantInvitation::withoutTenantScope()->where('tenant_id', $tenant->id)->firstOrFail();
    $this->get("{$host}/saas/invitations/{$invitation->token}")->assertOk();
    $this->post("{$host}/saas/invitations/{$invitation->token}", [
        'name' => 'Team Member',
        'password' => 'StrongPass123!',
    ])->assertRedirect('/admin');

    expect($invitation->fresh()->accepted_at)->not->toBeNull()
        ->and(User::withoutTenantScope()->where('tenant_id', $tenant->id)->where('email', 'member@cedar.test')->exists())->toBeTrue();

    // 3. Custom domain workflow with DNS verification
    $this->actingAs($owner)->get("{$host}/admin/domains")->assertOk();
    $this->actingAs($owner)->post("{$host}/admin/domains", [
        'domain' => 'shop.cedar-brand.com',
    ])->assertRedirect();

    $domain = TenantDomain::query()->where('tenant_id', $tenant->id)->where('domain', 'shop.cedar-brand.com')->firstOrFail();
    expect($domain->is_verified)->toBeFalse();

    $mockDns = Mockery::mock(DnsVerifier::class);
    $mockDns->shouldReceive('hasTxtRecord')->once()->andReturn(true);
    app()->instance(DnsVerifier::class, $mockDns);

    $this->actingAs($owner)->post("{$host}/admin/domains/{$domain->id}/verify")->assertRedirect();
    expect($domain->fresh()->is_verified)->toBeTrue();

    $this->actingAs($owner)->post("{$host}/admin/domains/{$domain->id}/primary")->assertRedirect();
    expect($domain->fresh()->is_primary)->toBeTrue()
        ->and($tenant->fresh()->custom_domain)->toBe('shop.cedar-brand.com');
});
