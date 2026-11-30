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

            $email = env('SAAS_SUPER_ADMIN_EMAIL');
            $password = env('SAAS_SUPER_ADMIN_PASSWORD');

            if (
                is_string($email) && $email !== ''
                && is_string($password) && $password !== ''
                && ! User::withoutTenantScope()->where('is_super_admin', true)->exists()
            ) {
                $super = new User;
                $super->forceFill([
                    'name' => 'Platform Super Admin',
                    'email' => strtolower(trim($email)),
                    'password' => Hash::make($password),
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
