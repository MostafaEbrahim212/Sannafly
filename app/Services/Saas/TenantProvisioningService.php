<?php

namespace App\Services\Saas;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Plan;
use App\Models\PriceType;
use App\Models\Role;
use App\Models\ShippingZone;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\ThemePreset;
use App\Models\User;
use App\Services\SettingsService;
use App\Services\Tenancy\TenantContext;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SettingsSeeder;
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
                app(RbacSeeder::class)->run();
                app(SettingsSeeder::class)->run();

                $superRole = Role::query()->where('slug', 'super-admin')->firstOrFail();

                $owner = User::query()->create([
                    'name' => trim($data['owner_name']),
                    'email' => Str::lower(trim($data['owner_email'])),
                    'password' => Hash::make($data['owner_password']),
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);

                $owner->roles()->sync([$superRole->id]);
                $tenant->update(['owner_user_id' => $owner->id]);

                $settings = app(SettingsService::class);
                $overrides = [
                    'site_name' => $tenant->name,
                    'site_name_ar' => $tenant->name,
                    'brand_name' => $tenant->name,
                    'brand_name_ar' => $tenant->name,
                    'currency' => $currency,
                    'default_locale' => $locale,
                    'contact_email' => $owner->email,
                    'hero_title' => "Welcome to {$tenant->name}",
                    'hero_title_ar' => "مرحباً بكم في {$tenant->name}",
                    'footer_text' => "© {$tenant->name}. Powered by Sannafly.",
                    'footer_text_ar' => "جميع الحقوق محفوظة © {$tenant->name}",
                ];

                foreach ($overrides as $key => $val) {
                    $settings->set($key, (string) $val, 'general', 'string', true);
                }

                $this->seedStarterStoreData($owner);

                return $owner;
            });

            $trialDays = array_key_exists('trial_days', $data) && $data['trial_days'] !== null
                ? (int) $data['trial_days']
                : (int) ($plan->trial_days ?? config('saas.trial_days', 14));

            $this->subscriptions->startTrial($tenant, $plan, max(1, $trialDays));

            return ['tenant' => $tenant->fresh(), 'owner' => $owner];
        });
    }

    /**
     * Seed non-product starter data (categories, brands, theme presets, shipping zones, coupon, price type)
     * so merchants can immediately preview and customize their storefront.
     */
    private function seedStarterStoreData(User $owner): void
    {
        $categories = [
            ['name' => 'Electronics', 'name_ar' => 'إلكترونيات', 'slug' => 'electronics', 'description' => 'Smart devices & gadgets', 'description_ar' => 'أجهزة ذكية وإلكترونيات حديثة', 'sort_order' => 1],
            ['name' => 'Fashion', 'name_ar' => 'أزياء', 'slug' => 'fashion', 'description' => 'Modern apparel & essentials', 'description_ar' => 'ملابس عصرية وإطلالات مميزة', 'sort_order' => 2],
            ['name' => 'Home & Living', 'name_ar' => 'المنزل والمعيشة', 'slug' => 'home-living', 'description' => 'Decor & home essentials', 'description_ar' => 'ديكور ومستلزمات المنزل', 'sort_order' => 3],
            ['name' => 'Accessories', 'name_ar' => 'إكسسوارات', 'slug' => 'accessories', 'description' => 'Daily carry & accessories', 'description_ar' => 'إكسسوارات يومية متكاملة', 'sort_order' => 4],
        ];
        foreach ($categories as $cat) {
            Category::query()->firstOrCreate(['slug' => $cat['slug']], $cat + ['is_visible' => true]);
        }

        $brands = [
            ['name' => 'Apex', 'name_ar' => 'أبيكس', 'slug' => 'apex', 'sort_order' => 1],
            ['name' => 'Nova', 'name_ar' => 'نوفا', 'slug' => 'nova', 'sort_order' => 2],
            ['name' => 'Studio', 'name_ar' => 'ستوديو', 'slug' => 'studio', 'sort_order' => 3],
        ];
        foreach ($brands as $brand) {
            Brand::query()->firstOrCreate(['slug' => $brand['slug']], $brand + ['is_visible' => true]);
        }

        PriceType::query()->firstOrCreate(
            ['slug' => 'regular'],
            ['name' => 'Regular Price', 'name_ar' => 'السعر الأساسي', 'is_default' => true, 'is_active' => true, 'sort_order' => 1]
        );
        PriceType::query()->firstOrCreate(
            ['slug' => 'sale'],
            ['name' => 'Sale Price', 'name_ar' => 'سعر العرض / الخصم', 'is_default' => false, 'is_active' => true, 'sort_order' => 2]
        );

        ShippingZone::query()->firstOrCreate(
            ['name' => 'Cairo & Giza'],
            ['name_ar' => 'القاهرة والجيزة', 'cities' => ['Cairo', 'Giza'], 'rate' => 50, 'free_shipping_threshold' => 1500, 'estimated_days' => '1-2 days', 'is_default' => true, 'is_active' => true, 'sort_order' => 1]
        );
        ShippingZone::query()->firstOrCreate(
            ['name' => 'Other Governorates'],
            ['name_ar' => 'باقي المحافظات', 'cities' => ['Alexandria', 'Mansoura', 'Tanta'], 'rate' => 75, 'free_shipping_threshold' => 2000, 'estimated_days' => '2-4 days', 'is_default' => false, 'is_active' => true, 'sort_order' => 2]
        );

        Coupon::query()->firstOrCreate(
            ['code' => 'WELCOME10'],
            ['name' => 'Welcome 10%', 'type' => 'percentage', 'value' => 10, 'is_active' => true]
        );

        $presets = [
            ['slug' => 'emerald-classic', 'name' => 'Emerald Classic', 'name_ar' => 'الزمردي الكلاسيكي', 'category' => 'modern', 'config' => ['primary_color' => '#0f766e', 'accent_color' => '#f59e0b']],
            ['slug' => 'midnight-indigo', 'name' => 'Midnight Indigo', 'name_ar' => 'نيلي ليلي', 'category' => 'bold', 'config' => ['primary_color' => '#4338ca', 'accent_color' => '#06b6d4']],
            ['slug' => 'warm-terracotta', 'name' => 'Warm Terracotta', 'name_ar' => 'تراكوتا دافئ', 'category' => 'minimal', 'config' => ['primary_color' => '#b45309', 'accent_color' => '#0d9488']],
        ];
        foreach ($presets as $preset) {
            ThemePreset::query()->firstOrCreate(
                ['slug' => $preset['slug']],
                $preset + ['is_system' => true, 'created_by' => $owner->id]
            );
        }
    }
}
