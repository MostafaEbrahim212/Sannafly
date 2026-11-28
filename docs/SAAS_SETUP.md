# Sannafly SaaS Local Setup

1. Install dependencies & build assets:
   ```sh
   composer install
   npm install
   npm run build
   ```
2. Run migrations & seed SaaS plans:
   ```sh
   php artisan migrate
   php artisan db:seed --class=SaasPlansSeeder
   ```
3. Enable SaaS mode in `.env` when testing multi-tenancy locally:
   ```env
   SAAS_MODE=true
   SAAS_PLATFORM_DOMAIN=sannafly.test
   ```
4. Create a Platform Super Admin user via `php artisan tinker`:
   ```php
   \App\Models\User::create([
       'name' => 'Platform Owner',
       'email' => 'super@sannafly.test',
       'password' => bcrypt('StrongPass123!'),
       'status' => 'active',
       'is_super_admin' => true,
       'email_verified_at' => now(),
   ]);
   ```
5. Visit `/saas/pricing`, `/saas/register`, or `/super-admin`.
