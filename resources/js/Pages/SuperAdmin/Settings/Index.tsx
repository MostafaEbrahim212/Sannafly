import React from 'react';
import { useForm } from '@inertiajs/react';
import SuperAdminLayout from '@/Layouts/SuperAdminLayout';
import { useTranslation } from '@/lib/i18n';

interface Props {
    platformSettings: {
        platform_name: string;
        support_email: string;
        default_trial_days: number;
        grace_days: number;
        manual_bank_instructions: string;
        hero_badge_ar: string;
        hero_badge_en: string;
        hero_title_ar: string;
        hero_title_en: string;
        hero_subtitle_ar: string;
        hero_subtitle_en: string;
        cta_primary_ar: string;
        cta_primary_en: string;
        accent_color: string;
        show_features: boolean;
        footer_text_ar: string;
        footer_text_en: string;
    };
    environment: {
        saas_mode: boolean;
        platform_domain: string;
        allow_custom_domains: boolean;
    };
}

export default function Index({ platformSettings, environment }: Props) {
    const { locale } = useTranslation();
    const ar = locale === 'ar';

    const form = useForm(platformSettings);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/super-admin/settings');
    };

    return (
        <SuperAdminLayout title={ar ? 'إعدادات المنصة وتخصيص الواجهة' : 'Platform & Landing Settings'}>
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <form onSubmit={submit} className="space-y-6 rounded-xl border border-slate-200 bg-white p-6 lg:col-span-2 dark:border-slate-800 dark:bg-slate-900">
                    <div className="space-y-4">
                        <h2 className="border-b border-slate-100 pb-2 text-base font-semibold dark:border-slate-800">
                            {ar ? 'الإعدادات العامة والاشتراكات' : 'General & Billing'}
                        </h2>
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label className="mb-1 block text-sm font-medium">{ar ? 'اسم المنصة' : 'Platform Name'}</label>
                                <input value={form.data.platform_name} onChange={(e) => form.setData('platform_name', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                            </div>
                            <div>
                                <label className="mb-1 block text-sm font-medium">{ar ? 'بريد الدعم الفني' : 'Support Email'}</label>
                                <input type="email" value={form.data.support_email} onChange={(e) => form.setData('support_email', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                            <div>
                                <label className="mb-1 block text-sm font-medium">{ar ? 'أيام التجربة الافتراضية' : 'Default Trial Days'}</label>
                                <input type="number" value={form.data.default_trial_days} onChange={(e) => form.setData('default_trial_days', Number(e.target.value))} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                            <div>
                                <label className="mb-1 block text-sm font-medium">{ar ? 'فترة السماح (أيام)' : 'Grace Period (days)'}</label>
                                <input type="number" value={form.data.grace_days} onChange={(e) => form.setData('grace_days', Number(e.target.value))} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium">{ar ? 'تعليمات التحويل البنكي للاشتراكات' : 'Manual Bank Transfer Instructions'}</label>
                            <textarea rows={3} value={form.data.manual_bank_instructions} onChange={(e) => form.setData('manual_bank_instructions', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                        </div>
                    </div>

                    <div className="space-y-4">
                        <h2 className="border-b border-slate-100 pb-2 text-base font-semibold dark:border-slate-800">
                            {ar ? 'تخصيص الصفحة الرئيسية للمنصة (Landing Page)' : 'SaaS Landing Page Customization'}
                        </h2>
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label className="mb-1 block text-xs font-medium">{ar ? 'الشارة العلوية (عربي)' : 'Hero Badge (AR)'}</label>
                                <input value={form.data.hero_badge_ar} onChange={(e) => form.setData('hero_badge_ar', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium">{ar ? 'الشارة العلوية (إنجليزي)' : 'Hero Badge (EN)'}</label>
                                <input value={form.data.hero_badge_en} onChange={(e) => form.setData('hero_badge_en', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium">{ar ? 'العنوان الرئيسي (عربي)' : 'Hero Title (AR)'}</label>
                                <input value={form.data.hero_title_ar} onChange={(e) => form.setData('hero_title_ar', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium">{ar ? 'العنوان الرئيسي (إنجليزي)' : 'Hero Title (EN)'}</label>
                                <input value={form.data.hero_title_en} onChange={(e) => form.setData('hero_title_en', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium">{ar ? 'الوصف (عربي)' : 'Hero Subtitle (AR)'}</label>
                                <textarea rows={2} value={form.data.hero_subtitle_ar} onChange={(e) => form.setData('hero_subtitle_ar', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium">{ar ? 'الوصف (إنجليزي)' : 'Hero Subtitle (EN)'}</label>
                                <textarea rows={2} value={form.data.hero_subtitle_en} onChange={(e) => form.setData('hero_subtitle_en', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium">{ar ? 'نص زر البدء (عربي)' : 'Primary CTA (AR)'}</label>
                                <input value={form.data.cta_primary_ar} onChange={(e) => form.setData('cta_primary_ar', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium">{ar ? 'نص زر البدء (إنجليزي)' : 'Primary CTA (EN)'}</label>
                                <input value={form.data.cta_primary_en} onChange={(e) => form.setData('cta_primary_en', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                            <div className="flex items-center gap-3">
                                <label className="text-xs font-medium">{ar ? 'لون المنصة الأساسي' : 'Brand Accent Color'}</label>
                                <input type="color" value={form.data.accent_color} onChange={(e) => form.setData('accent_color', e.target.value)} className="h-9 w-14 cursor-pointer rounded border" />
                            </div>
                            <label className="flex items-center gap-2 text-sm">
                                <input type="checkbox" checked={form.data.show_features} onChange={(e) => form.setData('show_features', e.target.checked)} />
                                <span>{ar ? 'إظهار قسم المميزات' : 'Show Features Grid'}</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" disabled={form.processing} className="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-emerald-500">
                        {ar ? 'حفظ التغييرات' : 'Save Platform Settings'}
                    </button>
                </form>

                <div className="space-y-3 rounded-xl border border-slate-200 bg-white p-6 text-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="font-semibold">{ar ? 'حالة البيئة (.env)' : 'Environment Status'}</h2>
                    <div className="flex justify-between"><span>SAAS_MODE</span><span className="font-mono font-semibold">{environment.saas_mode ? 'true' : 'false'}</span></div>
                    <div className="flex justify-between"><span>PLATFORM_DOMAIN</span><span className="font-mono">{environment.platform_domain}</span></div>
                    <div className="flex justify-between"><span>CUSTOM_DOMAINS</span><span className="font-mono">{environment.allow_custom_domains ? 'true' : 'false'}</span></div>
                </div>
            </div>
        </SuperAdminLayout>
    );
}
