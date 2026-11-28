<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\PlatformSettingsController;
use App\Models\Plan;
use App\Services\Saas\TenantProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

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

    public function register(Request $request): RedirectResponse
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

        Auth::guard('web')->login($result['owner']);
        $request->session()->regenerate();

        return redirect('/admin')->with('success', __('Your store has been created! Welcome to Sannafly.'));
    }
}
