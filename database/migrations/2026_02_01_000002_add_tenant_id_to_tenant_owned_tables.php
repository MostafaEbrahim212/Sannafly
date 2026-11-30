<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $tenantTables = [
        'users',
        'roles',
        'products',
        'categories',
        'brands',
        'attributes',
        'attribute_options',
        'product_variations',
        'product_prices',
        'product_images',
        'stock_movements',
        'price_types',
        'customers',
        'customer_addresses',
        'wishlists',
        'product_reviews',
        'product_inquiries',
        'orders',
        'order_items',
        'payments',
        'payment_methods',
        'coupons',
        'coupon_redemptions',
        'shipping_zones',
        'settings',
        'theme_presets',
        'import_jobs',
        'audit_logs',
        'notifications',
    ];

    public function up(): void
    {
        foreach ($this->tenantTables as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('tenant_id')->nullable()->after('id')->index();
            });
        }

        // Convert single-column unique constraints into composite (tenant_id, col) unique constraints
        $compositeUniques = [
            'users' => ['email'],
            'roles' => ['slug'],
            'products' => ['sku', 'slug'],
            'categories' => ['slug'],
            'brands' => ['slug'],
            'attributes' => ['slug'],
            'product_variations' => ['sku'],
            'price_types' => ['slug'],
            'customers' => ['email'],
            'orders' => ['order_number'],
            'payment_methods' => ['code', 'driver'],
            'coupons' => ['code'],
            'settings' => ['key'],
            'theme_presets' => ['slug'],
        ];

        foreach ($compositeUniques as $tableName => $columns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            foreach ($columns as $column) {
                try {
                    Schema::table($tableName, function (Blueprint $table) use ($column): void {
                        $table->dropUnique([$column]);
                    });
                } catch (Throwable) {
                    // Index may have a custom name or not exist in some drivers
                }

                try {
                    Schema::table($tableName, function (Blueprint $table) use ($column): void {
                        $table->unique(['tenant_id', $column]);
                    });
                } catch (Throwable) {
                    // Composite index already exists
                }
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tenantTables) as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->dropIndex([$tableName.'_tenant_id_index']);
                $table->dropColumn('tenant_id');
            });
        }
    }
};
