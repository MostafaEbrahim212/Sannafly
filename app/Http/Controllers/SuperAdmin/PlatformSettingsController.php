<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlatformSettingsController extends Controller
{
    public function index(): Response
    {
        $rows = Setting::withoutTenantScope()
            ->whereNull('tenant_id')
            ->where('group', 'saas_platform')
            ->pluck('value', 'key');

        return Inertia::render('SuperAdmin/Settings/Index', [
            'platformSettings' => [
                'platform_name' => $rows['saas_platform_name'] ?? 'Sannafly Cloud',
                'support_email' => $rows['saas_support_email'] ?? '',
                'default_trial_days' => (int) ($rows['saas_default_trial_days'] ?? config('saas.trial_days', 14)),
                'grace_days' => (int) ($rows['saas_grace_days'] ?? config('saas.grace_days', 7)),
                'manual_bank_instructions' => $rows['saas_manual_bank_instructions'] ?? '',
            ],
            'environment' => [
                'saas_mode' => (bool) config('saas.mode'),
                'platform_domain' => config('saas.platform_domain'),
                'allow_custom_domains' => (bool) config('saas.allow_custom_domains'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform_name' => ['required', 'string', 'max:120'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'default_trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'grace_days' => ['required', 'integer', 'min:1', 'max:60'],
            'manual_bank_instructions' => ['nullable', 'string', 'max:2000'],
        ]);

        $map = [
            'saas_platform_name' => $data['platform_name'],
            'saas_support_email' => (string) ($data['support_email'] ?? ''),
            'saas_default_trial_days' => (string) $data['default_trial_days'],
            'saas_grace_days' => (string) $data['grace_days'],
            'saas_manual_bank_instructions' => (string) ($data['manual_bank_instructions'] ?? ''),
        ];

        foreach ($map as $key => $value) {
            Setting::withoutTenantScope()->updateOrCreate(
                ['tenant_id' => null, 'key' => $key],
                ['value' => $value, 'group' => 'saas_platform', 'type' => 'string', 'is_public' => false]
            );
        }

        return back()->with('success', __('Platform settings saved.'));
    }
}
