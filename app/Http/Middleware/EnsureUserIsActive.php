<?php

namespace App\Http\Middleware;

use App\Services\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('saas.mode', false) && ($tenant = app(TenantContext::class)->getTenant())) {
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
        }

        $user = $request->user();

        if ($user && ! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors([
                'email' => __('Your account has been deactivated or suspended.'),
            ]);
        }

        return $next($request);
    }
}
