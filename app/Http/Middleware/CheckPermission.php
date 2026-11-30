<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user('web') ?? $request->user();

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        if (! $user instanceof User) {
            abort(403, 'Forbidden.');
        }

        if (! $user->isActive()) {
            abort(403, 'Your account is not active.');
        }

        if (config('saas.mode', false) && $user->isPlatformSuperAdmin()) {
            abort(403, 'Platform Super Admins must use the /super-admin panel.');
        }

        if (config('saas.mode', false) && app(TenantContext::class)->getTenant() === null && $user->tenant) {
            $scheme = $request->getScheme();
            $platformDomain = (string) config('saas.platform_domain', 'localhost');
            $port = $request->getPort();
            $portSuffix = in_array($port, [80, 443], true) ? '' : ":{$port}";
            $tenantRoot = "{$scheme}://{$user->tenant->subdomain}.{$platformDomain}{$portSuffix}";

            URL::forceRootUrl($tenantRoot);
            try {
                $handoffUrl = URL::temporarySignedRoute('saas.handoff', now()->addMinutes(5), [
                    'user' => $user->id,
                    'to' => $request->getRequestUri(),
                ]);
            } finally {
                URL::forceRootUrl(null);
            }

            return redirect()->away($handoffUrl);
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        abort(403, 'You do not have permission to perform this action.');
    }
}
