<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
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
