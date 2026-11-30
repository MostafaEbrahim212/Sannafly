<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (config('saas.mode', false)) {
            $this->call([
                SaasPlansSeeder::class,
            ]);

            if (! User::withoutTenantScope()->where('is_super_admin', true)->exists()) {
                $super = new User;
                $super->forceFill([
                    'name' => 'Sannafly Super Admin',
                    'email' => env('SAAS_SUPER_ADMIN_EMAIL', 'super@sannafly.com'),
                    'password' => Hash::make(env('SAAS_SUPER_ADMIN_PASSWORD', 'Sannafly@2026!')),
                    'status' => 'active',
                    'is_super_admin' => true,
                    'tenant_id' => null,
                    'email_verified_at' => now(),
                ])->save();
            }

            return;
        }

        $this->call([
            EssentialSeeder::class,
        ]);

        if (filter_var(env('APP_SEED_DEMO', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->call([
                DemoCatalogSeeder::class,
            ]);
        }
    }
}
