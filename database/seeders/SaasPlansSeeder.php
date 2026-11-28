<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlanFeature;
use Illuminate\Database\Seeder;

class SaasPlansSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'starter',
                'name' => 'Starter',
                'name_ar' => 'الباقة الأساسية',
                'description' => 'Ideal for new stores launching their online catalog.',
                'description_ar' => 'مثالية للمتاجر الجديدة لبدء عرض وبيع منتجاتها.',
                'monthly_price' => 199,
                'yearly_price' => 1990,
                'currency' => 'EGP',
                'trial_days' => 14,
                'sort_order' => 1,
                'features' => [
                    'max_products' => '50',
                    'max_orders_per_month' => '200',
                    'max_staff' => '2',
                    'max_custom_domains' => '0',
                    'custom_domains' => 'false',
                    'analytics' => 'true',
                ],
            ],
            [
                'slug' => 'growth',
                'name' => 'Growth',
                'name_ar' => 'باقة النمو',
                'description' => 'For growing merchants needing custom domains and larger teams.',
                'description_ar' => 'للمتاجر النامية مع دومين خاص وفريق عمل أكبر.',
                'monthly_price' => 499,
                'yearly_price' => 4990,
                'currency' => 'EGP',
                'trial_days' => 14,
                'sort_order' => 2,
                'features' => [
                    'max_products' => '500',
                    'max_orders_per_month' => '2500',
                    'max_staff' => '10',
                    'max_custom_domains' => '1',
                    'custom_domains' => 'true',
                    'analytics' => 'true',
                ],
            ],
            [
                'slug' => 'enterprise',
                'name' => 'Enterprise',
                'name_ar' => 'باقة الشركات',
                'description' => 'Unlimited catalog scale, custom domains, and full team access.',
                'description_ar' => 'سعة غير محدودة للمنتجات والطلبات وفريق العمل.',
                'monthly_price' => 999,
                'yearly_price' => 9990,
                'currency' => 'EGP',
                'trial_days' => 14,
                'sort_order' => 3,
                'features' => [
                    'max_products' => '-1',
                    'max_orders_per_month' => '-1',
                    'max_staff' => '-1',
                    'max_custom_domains' => '5',
                    'custom_domains' => 'true',
                    'analytics' => 'true',
                ],
            ],
        ];

        foreach ($plans as $data) {
            $features = $data['features'];
            unset($data['features']);

            $plan = Plan::query()->updateOrCreate(['slug' => $data['slug']], $data);

            foreach ($features as $key => $value) {
                PlanFeature::query()->updateOrCreate(
                    ['plan_id' => $plan->id, 'key' => $key],
                    ['value' => $value]
                );
            }
        }
    }
}
