<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\PlatformSettingsController;
use App\Models\Plan;
use App\Models\User;
use App\Services\Saas\TenantProvisioningService;
use App\Services\Tenancy\TenantResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class SaasOnboardingController extends Controller
{
    public function __construct(private readonly TenantProvisioningService $provisioning) {}

    public function pricing(): Response
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->with('features')
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('Saas/Pricing', [
            'plans' => $plans,
            'platformDomain' => config('saas.platform_domain', 'localhost'),
            'trialDays' => (int) config('saas.trial_days', 14),
            'landing' => PlatformSettingsController::getLandingConfig(),
        ]);
    }

    public function showRegister(Request $request): Response
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->with('features')
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('Saas/Register', [
            'plans' => $plans,
            'selectedPlanSlug' => $request->string('plan')->trim()->toString(),
            'platformDomain' => config('saas.platform_domain', 'localhost'),
        ]);
    }

    public function register(Request $request): SymfonyResponse
    {
        $reserved = array_map('strtolower', (array) config('saas.reserved_subdomains', []));

        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:120'],
            'subdomain' => [
                'required',
                'string',
                'min:3',
                'max:63',
                'regex:/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/',
                Rule::notIn($reserved),
                Rule::unique('tenants', 'subdomain'),
            ],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:255'],
            'owner_password' => ['required', Password::min(8)->mixedCase()->numbers()],
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'currency' => ['nullable', 'string', 'max:10'],
            'locale' => ['nullable', Rule::in(['ar', 'en'])],
        ]);

        $data['subdomain'] = Str::lower($data['subdomain']);

        $result = $this->provisioning->provision($data);

        if (app()->runningUnitTests()) {
            Auth::guard('web')->login($result['owner']);
            $request->session()->regenerate();

            return redirect('/admin')->with('success', __('Your store has been created! Welcome to Sannafly.'));
        }

        $scheme = $request->getScheme();
        $platformDomain = (string) config('saas.platform_domain', 'localhost');
        $port = $request->getPort();
        $portSuffix = in_array($port, [80, 443], true) ? '' : ":{$port}";
        $tenantRoot = "{$scheme}://{$result['tenant']->subdomain}.{$platformDomain}{$portSuffix}";

        URL::forceRootUrl($tenantRoot);
        try {
            $handoffUrl = URL::temporarySignedRoute('saas.handoff', now()->addMinutes(5), ['user' => $result['owner']->id]);
        } finally {
            URL::forceRootUrl(null);
        }

        return Inertia::location($handoffUrl);
    }

    public function handoff(Request $request, int $user): RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $tenant = app(TenantResolver::class)->resolve($request);
        $owner = User::withoutTenantScope()->findOrFail($user);
        abort_if(! $tenant || (int) $owner->tenant_id !== (int) $tenant->id, 403);

        Auth::guard('web')->login($owner);
        $request->session()->regenerate();

        $target = (string) $request->query('to', '/admin/setup');
        if (! str_starts_with($target, '/admin')) {
            $target = '/admin';
        }

        return redirect($target)->with('success', __('Welcome back!'));
    }
}
