<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web') ?? $request->user();

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        if (! $user instanceof User || ! $user->isActive() || ! $user->isPlatformSuperAdmin()) {
            abort(403, 'Platform Super Admin access required.');
        }

        return $next($request);
    }
}
