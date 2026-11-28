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
        <SuperAdminLayout title={ar ? 'إعدادات المنصة العامة' : 'Platform Settings'}>
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <form onSubmit={submit} className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 lg:col-span-2 dark:border-slate-800 dark:bg-slate-900">
                    <div>
                        <label className="mb-1 block text-sm font-medium">{ar ? 'اسم المنصة' : 'Platform Name'}</label>
                        <input value={form.data.platform_name} onChange={(e) => form.setData('platform_name', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                    </div>
                    <div>
                        <label className="mb-1 block text-sm font-medium">{ar ? 'بريد الدعم الفني' : 'Support Email'}</label>
                        <input type="email" value={form.data.support_email} onChange={(e) => form.setData('support_email', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                    </div>
                    <div className="grid grid-cols-2 gap-4">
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
                        <textarea rows={4} value={form.data.manual_bank_instructions} onChange={(e) => form.setData('manual_bank_instructions', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                    </div>
                    <button type="submit" disabled={form.processing} className="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-medium text-white">
                        {ar ? 'حفظ الإعدادات' : 'Save Platform Settings'}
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
