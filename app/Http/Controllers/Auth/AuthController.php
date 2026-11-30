<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AuthController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login', [
            'isAdminLogin' => true,
        ]);
    }

    public function login(Request $request): SymfonyResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ]);

        $throttleKey = 'admin|'.Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
            ]);
        }

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            $this->audit->log('auth.failed_login', 'User', $user?->id, null, ['email' => $credentials['email']], $user, $request);

            throw ValidationException::withMessages([
                'email' => __('These credentials do not match our records.'),
            ]);
        }

        if (! $user->isActive()) {
            RateLimiter::hit($throttleKey, 60);
            $this->audit->log('auth.blocked_inactive', 'User', $user->id, null, ['status' => $user->status], $user, $request);

            throw ValidationException::withMessages([
                'email' => __('These credentials do not match our records.'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::guard('web')->login($user, (bool) ($credentials['remember'] ?? false));
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $this->audit->log('auth.login', 'User', $user->id, null, null, $user, $request);

        if (
            config('saas.mode', false)
            && ! app()->runningUnitTests()
            && ! $user->isPlatformSuperAdmin()
            && app(TenantContext::class)->getTenant() === null
            && $user->tenant
        ) {
            $scheme = $request->getScheme();
            $platformDomain = (string) config('saas.platform_domain', 'localhost');
            $port = $request->getPort();
            $portSuffix = in_array($port, [80, 443], true) ? '' : ":{$port}";
            $tenantRoot = "{$scheme}://{$user->tenant->subdomain}.{$platformDomain}{$portSuffix}";

            URL::forceRootUrl($tenantRoot);
            try {
                $handoffUrl = URL::temporarySignedRoute('saas.handoff', now()->addMinutes(5), [
                    'user' => $user->id,
                    'to' => '/admin',
                ]);
            } finally {
                URL::forceRootUrl(null);
            }

            return Inertia::location($handoffUrl);
        }

        $defaultTarget = $user->isPlatformSuperAdmin() ? '/super-admin' : '/admin';

        return redirect()->intended($defaultTarget);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();
        if ($user) {
            $this->audit->log('auth.logout', 'User', $user->id, null, null, $user, $request);
        }

        Auth::guard('web')->logout();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }
}
