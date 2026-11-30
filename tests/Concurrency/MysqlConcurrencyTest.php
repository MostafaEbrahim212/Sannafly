<?php

use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PriceType;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Services\OrderService;
use App\Services\Saas\Billing\SaasBillingService;
use App\Services\Saas\QuotaService;
use App\Services\Tenancy\TenantContext;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

it('prevents overselling and coupon over-redemption under concurrent MySQL transactions', function () {
    if (DB::getDriverName() !== 'mysql') {
        $this->markTestSkipped('MySQL 8 required for row-level lockForUpdate concurrency tests.');
    }

    $this->artisan('migrate:fresh', ['--force' => true]);
    $this->seed([RbacSeeder::class, SettingsSeeder::class]);

    $regular = PriceType::query()->where('slug', 'regular')->firstOrFail();
    $cod = PaymentMethod::query()->where('code', 'cod')->firstOrFail();
    $product = Product::factory()->create(['stock_quantity' => 3, 'track_inventory' => true, 'allow_backorder' => false]);
    ProductPrice::query()->create([
        'product_id' => $product->id,
        'price_type_id' => $regular->id,
        'amount' => '100.0000',
        'currency' => 'EGP',
        'min_quantity' => 1,
    ]);
    Coupon::factory()->create(['code' => 'RACE1', 'usage_limit' => 2, 'used_count' => 0]);

    $script = sprintf(
        'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); try { app(%s::class)->placeOrder(["customer_name"=>"Worker","customer_phone"=>"01012345678"], [["product_id"=>%d,"quantity"=>1]], %d, null, "RACE1"); echo "OK"; } catch (Throwable $e) { echo "FAIL"; }',
        OrderService::class,
        $product->id,
        $cod->id
    );

    $processes = [];
    for ($i = 0; $i < 6; $i++) {
        $p = new Process(['php', '-r', $script], base_path());
        $p->start();
        $processes[] = $p;
    }

    $okCount = 0;
    foreach ($processes as $p) {
        $p->wait();
        if (str_contains($p->getOutput(), 'OK')) {
            $okCount++;
        }
    }

    expect($okCount)->toBeLessThanOrEqual(2);
    expect($product->fresh()->stock_quantity)->toBeGreaterThanOrEqual(0);
})->group('mysql');

it('enforces atomic product quota, monthly order quota, and webhook idempotency under concurrent MySQL processes', function () {
    if (DB::getDriverName() !== 'mysql') {
        $this->markTestSkipped('MySQL 8 required for row-level lockForUpdate concurrency tests.');
    }

    $this->artisan('migrate:fresh', ['--force' => true]);
    $this->seed([RbacSeeder::class, SettingsSeeder::class]);

    $plan = Plan::query()->create([
        'name' => 'Concurrency Cap Plan',
        'name_ar' => 'باقة التزامن',
        'slug' => 'concurrency-cap-plan',
        'price_monthly' => 99,
        'price_yearly' => 990,
        'trial_days' => 14,
        'is_active' => true,
        'sort_order' => 1,
    ]);
    PlanFeature::query()->create(['plan_id' => $plan->id, 'key' => 'max_products', 'value' => '2']);
    PlanFeature::query()->create(['plan_id' => $plan->id, 'key' => 'max_orders_per_month', 'value' => '2']);

    $tenant = Tenant::query()->create([
        'name' => 'Race Tenant',
        'slug' => 'race-tenant',
        'subdomain' => 'race-tenant',
        'plan_id' => $plan->id,
        'status' => 'active',
        'subscription_status' => 'active',
    ]);

    [$regular, $cod] = app(TenantContext::class)->runForTenant($tenant, function () use ($tenant): array {
        $regular = PriceType::query()->create([
            'name' => 'Regular',
            'slug' => 'regular',
            'is_default' => true,
            'sort_order' => 1,
        ]);
        $cod = PaymentMethod::query()->create([
            'name' => 'Cash on Delivery',
            'name_ar' => 'الدفع عند الاستلام',
            'code' => 'cod',
            'driver' => 'cod',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $p1 = Product::factory()->create(['tenant_id' => $tenant->id, 'stock_quantity' => 50, 'track_inventory' => true]);
        ProductPrice::query()->create([
            'product_id' => $p1->id,
            'price_type_id' => $regular->id,
            'amount' => '50.0000',
            'currency' => 'EGP',
            'min_quantity' => 1,
        ]);

        return [$regular, $cod];
    });

    // 1. Concurrent product quota enforcement (1 existing, limit 2 => at most 1 more may succeed)
    $productScript = sprintf(
        'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $tenant = %s::findOrFail(%d); try { app(%s::class)->runForTenant($tenant, fn () => app(%s::class)->consumeAtomically($tenant, "max_products", fn () => %s::factory()->create(["tenant_id" => $tenant->id]))); echo "OK"; } catch (Throwable $e) { echo "FAIL"; }',
        Tenant::class,
        $tenant->id,
        TenantContext::class,
        QuotaService::class,
        Product::class
    );

    $productProcesses = [];
    for ($i = 0; $i < 5; $i++) {
        $p = new Process(['php', '-r', $productScript], base_path());
        $p->start();
        $productProcesses[] = $p;
    }
    foreach ($productProcesses as $p) {
        $p->wait();
    }
    expect(Product::withoutTenantScope()->where('tenant_id', $tenant->id)->count())->toBe(2);

    // 2. Concurrent monthly order quota enforcement (0 existing, limit 2 => at most 2 may succeed)
    $products = Product::withoutTenantScope()->where('tenant_id', $tenant->id)->get();
    foreach ($products as $prod) {
        $prod->update([
            'status' => 'published',
            'visibility' => 'public',
            'stock_quantity' => 50,
            'track_inventory' => true,
        ]);
        ProductPrice::query()->firstOrCreate(
            ['product_id' => $prod->id, 'price_type_id' => $regular->id, 'min_quantity' => 1],
            ['amount' => '50.0000', 'currency' => 'EGP']
        );
    }
    $orderProcesses = [];
    for ($i = 0; $i < 5; $i++) {
        $targetProduct = $products[$i % $products->count()];
        $orderScript = sprintf(
            'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $tenant = %s::findOrFail(%d); try { app(%s::class)->runForTenant($tenant, fn () => app(%s::class)->placeOrder(["customer_name"=>"Race","customer_phone"=>"01012345678"], [["product_id"=>%d,"quantity"=>1]], %d)); echo "OK"; } catch (Throwable $e) { echo "FAIL:".get_class($e).":".$e->getMessage(); }',
            Tenant::class,
            $tenant->id,
            TenantContext::class,
            OrderService::class,
            $targetProduct->id,
            $cod->id
        );
        $p = new Process(['php', '-r', $orderScript], base_path());
        $p->start();
        $orderProcesses[] = $p;
    }
    $orderOutputs = [];
    foreach ($orderProcesses as $p) {
        $p->wait();
        $orderOutputs[] = trim($p->getOutput().$p->getErrorOutput());
    }
    expect(Order::withoutTenantScope()->where('tenant_id', $tenant->id)->count())->toBe(2, implode(' | ', $orderOutputs));

    // 3. Concurrent webhook processing idempotency
    $payment = SubscriptionPayment::query()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $plan->id,
        'gateway' => 'paymob',
        'transaction_reference' => 'RACE-TXN-999',
        'amount' => 99,
        'currency' => 'EGP',
        'status' => 'pending',
        'payload' => ['billing_cycle' => 'monthly'],
    ]);

    $webhookScript = sprintf(
        'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); config(["saas.webhooks.paymob.secret" => "race-secret"]); $payload = ["transaction_id" => "RACE-TXN-999", "status" => "paid"]; $raw = json_encode($payload); $sig = hash_hmac("sha256", $raw, "race-secret"); try { app(%s::class)->handleVerifiedWebhook("paymob", $payload, $raw, $sig); echo "OK"; } catch (Throwable $e) { echo "FAIL:".$e->getMessage(); }',
        SaasBillingService::class
    );
    $webhookProcesses = [];
    for ($i = 0; $i < 5; $i++) {
        $p = new Process(['php', '-r', $webhookScript], base_path());
        $p->start();
        $webhookProcesses[] = $p;
    }
    foreach ($webhookProcesses as $p) {
        $p->wait();
    }
    expect($payment->fresh()->status)->toBe('paid');
    expect($tenant->fresh()->status)->toBe('active');
    expect($tenant->subscriptions()->where('status', 'active')->count())->toBe(1);
})->group('mysql');
