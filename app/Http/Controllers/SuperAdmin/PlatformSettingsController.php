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
    public static function getLandingConfig(): array
    {
        $rows = Setting::withoutTenantScope()
            ->whereNull('tenant_id')
            ->where('group', 'saas_platform')
            ->pluck('value', 'key');

        return [
            'platform_name' => $rows['saas_platform_name'] ?? 'Sannafly Cloud',
            'hero_badge_ar' => $rows['saas_hero_badge_ar'] ?? 'منصة التجارة الإلكترونية السحابية المتكاملة',
            'hero_badge_en' => $rows['saas_hero_badge_en'] ?? 'All-in-One Cloud E-Commerce Platform',
            'hero_title_ar' => $rows['saas_hero_title_ar'] ?? 'أطلق متجرك الإلكتروني المستقل في دقائق',
            'hero_title_en' => $rows['saas_hero_title_en'] ?? 'Launch Your Independent Online Store in Minutes',
            'hero_subtitle_ar' => $rows['saas_hero_subtitle_ar'] ?? 'احصل على متجرك الخاص بدومين فرعي أو دومين مخصص، مع لوحة تحكم متكاملة للمنتجات والطلبات والموظفين وعزل كامل لبياناتك.',
            'hero_subtitle_en' => $rows['saas_hero_subtitle_en'] ?? 'Get your own branded storefront with subdomain or custom domain, full catalog, orders, staff permissions, and complete data isolation.',
            'cta_primary_ar' => $rows['saas_cta_primary_ar'] ?? 'ابدأ تجربتك المجانية الآن',
            'cta_primary_en' => $rows['saas_cta_primary_en'] ?? 'Start Your Free Trial',
            'accent_color' => $rows['saas_accent_color'] ?? '#10b981',
            'show_features' => ($rows['saas_show_features'] ?? '1') === '1',
            'footer_text_ar' => $rows['saas_footer_text_ar'] ?? 'جميع الحقوق محفوظة © Sannafly Cloud',
            'footer_text_en' => $rows['saas_footer_text_en'] ?? 'All rights reserved © Sannafly Cloud',
        ];
    }

    public function index(): Response
    {
        $rows = Setting::withoutTenantScope()
            ->whereNull('tenant_id')
            ->where('group', 'saas_platform')
            ->pluck('value', 'key');

        return Inertia::render('SuperAdmin/Settings/Index', [
            'platformSettings' => array_merge(self::getLandingConfig(), [
                'support_email' => $rows['saas_support_email'] ?? '',
                'default_trial_days' => (int) ($rows['saas_default_trial_days'] ?? config('saas.trial_days', 14)),
                'grace_days' => (int) ($rows['saas_grace_days'] ?? config('saas.grace_days', 7)),
                'manual_bank_instructions' => $rows['saas_manual_bank_instructions'] ?? '',
            ]),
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
            'hero_badge_ar' => ['nullable', 'string', 'max:160'],
            'hero_badge_en' => ['nullable', 'string', 'max:160'],
            'hero_title_ar' => ['nullable', 'string', 'max:200'],
            'hero_title_en' => ['nullable', 'string', 'max:200'],
            'hero_subtitle_ar' => ['nullable', 'string', 'max:500'],
            'hero_subtitle_en' => ['nullable', 'string', 'max:500'],
            'cta_primary_ar' => ['nullable', 'string', 'max:100'],
            'cta_primary_en' => ['nullable', 'string', 'max:100'],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'show_features' => ['nullable', 'boolean'],
            'footer_text_ar' => ['nullable', 'string', 'max:200'],
            'footer_text_en' => ['nullable', 'string', 'max:200'],
        ]);

        $map = [
            'saas_platform_name' => $data['platform_name'],
            'saas_support_email' => (string) ($data['support_email'] ?? ''),
            'saas_default_trial_days' => (string) $data['default_trial_days'],
            'saas_grace_days' => (string) $data['grace_days'],
            'saas_manual_bank_instructions' => (string) ($data['manual_bank_instructions'] ?? ''),
            'saas_hero_badge_ar' => (string) ($data['hero_badge_ar'] ?? ''),
            'saas_hero_badge_en' => (string) ($data['hero_badge_en'] ?? ''),
            'saas_hero_title_ar' => (string) ($data['hero_title_ar'] ?? ''),
            'saas_hero_title_en' => (string) ($data['hero_title_en'] ?? ''),
            'saas_hero_subtitle_ar' => (string) ($data['hero_subtitle_ar'] ?? ''),
            'saas_hero_subtitle_en' => (string) ($data['hero_subtitle_en'] ?? ''),
            'saas_cta_primary_ar' => (string) ($data['cta_primary_ar'] ?? ''),
            'saas_cta_primary_en' => (string) ($data['cta_primary_en'] ?? ''),
            'saas_accent_color' => (string) ($data['accent_color'] ?? '#10b981'),
            'saas_show_features' => ! empty($data['show_features']) ? '1' : '0',
            'saas_footer_text_ar' => (string) ($data['footer_text_ar'] ?? ''),
            'saas_footer_text_en' => (string) ($data['footer_text_en'] ?? ''),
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
