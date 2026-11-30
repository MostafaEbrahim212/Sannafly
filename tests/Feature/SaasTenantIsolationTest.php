<?php

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ImageService;
use App\Services\SettingsService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('isolates products, categories, orders, customers, coupons, settings, and storage across tenants', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
    ]);

    $tenantA = Tenant::create(['name' => 'Store A', 'slug' => 'store-a', 'subdomain' => 'store-a', 'status' => 'active']);
    $tenantB = Tenant::create(['name' => 'Store B', 'slug' => 'store-b', 'subdomain' => 'store-b', 'status' => 'active']);

    $context = app(TenantContext::class);

    // Seed Tenant A with identical SKU, slug, coupon code, and setting key
    $context->runForTenant($tenantA, function () {
        $catA = Category::create(['name' => 'Electronics', 'slug' => 'electronics', 'is_visible' => true]);
        Product::factory()->create(['sku' => 'SHARED-SKU-1', 'slug' => 'shared-prod', 'name' => 'Tenant A Phone', 'category_id' => $catA->id]);
        $custA = Customer::factory()->create(['email' => 'buyer@shared.test', 'name' => 'Buyer A']);
        Order::factory()->create(['customer_id' => $custA->id, 'order_number' => 'ORD-1001']);
        Coupon::create(['code' => 'WELCOME10', 'type' => 'percentage', 'value' => 10, 'is_active' => true]);
        app(SettingsService::class)->set('site_name', 'Alpha Brand', 'general', 'string', true);
    });

    // Seed Tenant B with the SAME SKU, slug, coupon code, email, and setting key
    $productB = $context->runForTenant($tenantB, function () {
        $catB = Category::create(['name' => 'Electronics', 'slug' => 'electronics', 'is_visible' => true]);
        $p = Product::factory()->create(['sku' => 'SHARED-SKU-1', 'slug' => 'shared-prod', 'name' => 'Tenant B Laptop', 'category_id' => $catB->id]);
        $custB = Customer::factory()->create(['email' => 'buyer@shared.test', 'name' => 'Buyer B']);
        Order::factory()->create(['customer_id' => $custB->id, 'order_number' => 'ORD-1001']);
        Coupon::create(['code' => 'WELCOME10', 'type' => 'percentage', 'value' => 15, 'is_active' => true]);
        app(SettingsService::class)->set('site_name', 'Beta Brand', 'general', 'string', true);

        return $p;
    });

    // Verify Tenant A sees ONLY Tenant A data & cache
    $context->runForTenant($tenantA, function () use ($productB) {
        expect(Product::count())->toBe(1)
            ->and(Product::first()->name)->toBe('Tenant A Phone')
            ->and(Product::find($productB->id))->toBeNull()
            ->and(Order::count())->toBe(1)
            ->and(Customer::first()->name)->toBe('Buyer A')
            ->and(Coupon::first()->value)->toBe('10.0000')
            ->and(app(SettingsService::class)->get('site_name'))->toBe('Alpha Brand');
    });

    // Verify Tenant B sees ONLY Tenant B data & cache
    $context->runForTenant($tenantB, function () {
        expect(Product::count())->toBe(1)
            ->and(Product::first()->name)->toBe('Tenant B Laptop')
            ->and(app(SettingsService::class)->get('site_name'))->toBe('Beta Brand');
    });

    // Verify HTTP cross-tenant IDOR protection on admin product edit
    $adminA = $context->runForTenant($tenantA, function () {
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner', 'is_system' => true]);
        $u = User::factory()->create(['status' => 'active']);
        $u->roles()->sync([$role->id]);

        return $u;
    });

    $this->actingAs($adminA, 'web')
        ->get("http://store-a.sannafly.test/admin/products/{$productB->id}/edit")
        ->assertNotFound();

    // Verify Tenant Storage isolation & cross-tenant file deletion block
    Storage::fake('public');
    $pathA = $context->runForTenant($tenantA, function () {
        $file = UploadedFile::fake()->image('a.jpg', 100, 100);

        return app(ImageService::class)->processAndStore($file, 'products')['path'];
    });

    expect($pathA)->toStartWith("tenants/{$tenantA->id}/products/");
    Storage::disk('public')->assertExists($pathA);

    // Tenant B attempting to delete Tenant A's file must be ignored
    $context->runForTenant($tenantB, function () use ($pathA) {
        app(ImageService::class)->deleteFiles([$pathA]);
    });
    Storage::disk('public')->assertExists($pathA);
});

it('allows two different tenants to create products with the same SKU and slug via HTTP', function (): void {
    config([
        'saas.mode' => true,
        'saas.platform_domain' => 'sannafly.test',
    ]);

    $tenantA = Tenant::create(['name' => 'Alpha', 'slug' => 'alpha-sku', 'subdomain' => 'alpha-sku', 'status' => 'active']);
    $tenantB = Tenant::create(['name' => 'Beta', 'slug' => 'beta-sku', 'subdomain' => 'beta-sku', 'status' => 'active']);

    $context = app(TenantContext::class);
    $ownerA = $context->runForTenant($tenantA, function (): User {
        $role = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin']);
        $u = User::factory()->create(['email' => 'a@sku.test', 'status' => 'active']);
        $u->roles()->sync([$role->id]);

        return $u;
    });
    $ownerB = $context->runForTenant($tenantB, function (): User {
        $role = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin']);
        $u = User::factory()->create(['email' => 'b@sku.test', 'status' => 'active']);
        $u->roles()->sync([$role->id]);

        return $u;
    });

    $this->actingAs($ownerA)->post('http://alpha-sku.sannafly.test/admin/products', [
        'name' => 'Same Item',
        'sku' => 'SAME-SKU-99',
        'slug' => 'same-item',
        'status' => 'published',
        'visibility' => 'public',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->actingAs($ownerB)->post('http://beta-sku.sannafly.test/admin/products', [
        'name' => 'Same Item',
        'sku' => 'SAME-SKU-99',
        'slug' => 'same-item',
        'status' => 'published',
        'visibility' => 'public',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(Product::withoutTenantScope()->where('sku', 'SAME-SKU-99')->count())->toBe(2);
});
