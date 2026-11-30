<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\Tenancy\TenantContext;
use App\Services\Tenancy\TenantResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(
        private readonly TenantResolver $resolver,
        private readonly TenantContext $context,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('saas.mode', false)) {
            $this->context->setTenant(null);

            return $next($request);
        }

        // Super Admin and SaaS platform routes operate in platform context (no tenant scope)
        if ($request->is('super-admin*') || $request->is('saas*') || $request->is('up')) {
            $this->context->setTenant(null);

            return $next($request);
        }

        $tenant = $this->resolver->resolve($request);

        if (! $tenant) {
            // Allow platform root routes when no tenant subdomain/domain is targeted
            if ($this->isPlatformRootHost($request)) {
                $this->context->setTenant(null);

                if (
                    $request->is('admin')
                    || ($request->is('admin/*') && ! $request->is('admin/login', 'admin/logout', 'admin/forgot-password', 'admin/reset-password*'))
                ) {
                    $admin = Auth::guard('web')->user();
                    if ($admin) {
                        if ($admin->isPlatformSuperAdmin()) {
                            return redirect('/super-admin');
                        }

                        if ($admin->tenant) {
                            $scheme = $request->getScheme();
                            $platformDomain = (string) config('saas.platform_domain', 'localhost');
                            $port = $request->getPort();
                            $portSuffix = in_array($port, [80, 443], true) ? '' : ":{$port}";

                            return redirect()->away("{$scheme}://{$admin->tenant->subdomain}.{$platformDomain}{$portSuffix}/admin");
                        }
                    }
                }

                return $next($request);
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Store not found.'], 404);
            }

            abort(404, 'Store not found.');
        }

        if (! $tenant->isAccessible()) {
            $msg = match ($tenant->status) {
                Tenant::STATUS_SUSPENDED => 'This store is temporarily suspended.',
                Tenant::STATUS_EXPIRED => 'This store subscription has expired.',
                Tenant::STATUS_ARCHIVED => 'This store has been archived.',
                default => 'This store is unavailable.',
            };

            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 503);
            }

            abort(503, $msg);
        }

        // Prevent cross-tenant admin or customer session leakage if a user authenticated on Tenant A visits Tenant B
        $admin = Auth::guard('web')->user();
        if ($admin && ! $admin->is_super_admin && $admin->tenant_id !== null && (int) $admin->tenant_id !== (int) $tenant->id) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        }

        $customer = Auth::guard('customer')->user();
        if ($customer && $customer->tenant_id !== null && (int) $customer->tenant_id !== (int) $tenant->id) {
            Auth::guard('customer')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        }

        $this->context->setTenant($tenant);

        return $next($request);
    }

    private function isPlatformRootHost(Request $request): bool
    {
        $host = strtolower(trim($request->getHost()));
        $platformDomain = strtolower(trim((string) config('saas.platform_domain', 'localhost')));

        if ($platformDomain === 'localhost' && $host === '127.0.0.1') {
            return true;
        }

        return $host === $platformDomain || $host === "www.{$platformDomain}";
    }
}
