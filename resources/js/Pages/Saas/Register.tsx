import React, { useEffect } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { Languages } from 'lucide-react';
import ThemeToggle from '@/Components/ThemeToggle';
import { useColorMode } from '@/lib/colorMode';
import { useTranslation } from '@/lib/i18n';

interface Props {
    plans: any[];
    selectedPlanSlug?: string;
    platformDomain: string;
}

export default function Register({ plans, selectedPlanSlug, platformDomain }: Props) {
    const { locale, dir } = useTranslation();
    const { mode, isDark, setMode } = useColorMode();
    const ar = locale === 'ar';

    useEffect(() => {
        document.documentElement.dir = dir;
        document.documentElement.lang = locale;
    }, [dir, locale]);

    const defaultPlan = plans.find((p) => p.slug === selectedPlanSlug)?.id ?? plans[0]?.id ?? '';

    const form = useForm({
        store_name: '',
        subdomain: '',
        owner_name: '',
        owner_email: '',
        owner_password: '',
        plan_id: defaultPlan,
        currency: 'EGP',
        locale: ar ? 'ar' : 'en',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/saas/register');
    };

    return (
        <div dir={dir} className="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-12 dark:bg-slate-950 dark:text-slate-100">
            <Head title={ar ? 'إنشاء متجر جديد — Sannafly' : 'Create Your Store — Sannafly'} />
            <div className="mb-4 flex items-center gap-2">
                <a
                    href={`/locale/${ar ? 'en' : 'ar'}`}
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                >
                    <Languages className="h-3.5 w-3.5" />
                    <span>{ar ? 'English' : 'العربية'}</span>
                </a>
                <ThemeToggle mode={mode} isDark={isDark} onChange={setMode} locale={locale} variant="segmented" />
            </div>
            <div className="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h1 className="text-2xl font-bold">{ar ? 'أنشئ متجرك الإلكتروني الآن' : 'Create Your Online Store'}</h1>
                <p className="mt-1 text-sm text-slate-500">{ar ? 'ابدأ تجربتك المجانية خلال ثوانٍ' : 'Start your free trial in seconds'}</p>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <div>
                        <label className="mb-1 block text-sm font-medium">{ar ? 'اسم المتجر' : 'Store Name'}</label>
                        <input
                            value={form.data.store_name}
                            onChange={(e) => form.setData('store_name', e.target.value)}
                            className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                            required
                        />
                        {form.errors.store_name && <p className="mt-1 text-xs text-rose-500">{form.errors.store_name}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium">{ar ? 'رابط المتجر (Subdomain)' : 'Store Subdomain'}</label>
                        <div className="flex items-center rounded-lg border dark:border-slate-700">
                            <input
                                value={form.data.subdomain}
                                onChange={(e) => form.setData('subdomain', e.target.value.toLowerCase())}
                                className="flex-1 rounded-s-lg px-3 py-2 text-sm dark:bg-slate-950"
                                placeholder="mystore"
                                required
                            />
                            <span className="border-s px-3 py-2 text-xs text-slate-500 dark:border-slate-700">.{platformDomain}</span>
                        </div>
                        {form.errors.subdomain && <p className="mt-1 text-xs text-rose-500">{form.errors.subdomain}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium">{ar ? 'الباقة' : 'Plan'}</label>
                        <select
                            value={form.data.plan_id}
                            onChange={(e) => form.setData('plan_id', Number(e.target.value))}
                            className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                        >
                            {plans.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {ar ? p.name_ar || p.name : p.name} ({p.monthly_price} {p.currency}/{ar ? 'شهر' : 'mo'})
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label className="mb-1 block text-sm font-medium">{ar ? 'الاسم الكامل' : 'Your Name'}</label>
                            <input value={form.data.owner_name} onChange={(e) => form.setData('owner_name', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                            {form.errors.owner_name && <p className="mt-1 text-xs text-rose-500">{form.errors.owner_name}</p>}
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium">{ar ? 'البريد الإلكتروني' : 'Email'}</label>
                            <input type="email" value={form.data.owner_email} onChange={(e) => form.setData('owner_email', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                            {form.errors.owner_email && <p className="mt-1 text-xs text-rose-500">{form.errors.owner_email}</p>}
                        </div>
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium">{ar ? 'كلمة المرور' : 'Password'}</label>
                        <input type="password" value={form.data.owner_password} onChange={(e) => form.setData('owner_password', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                        {form.errors.owner_password && <p className="mt-1 text-xs text-rose-500">{form.errors.owner_password}</p>}
                    </div>

                    <button type="submit" disabled={form.processing} className="w-full rounded-xl bg-emerald-600 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500">
                        {ar ? 'إنشاء المتجر والبدء الآن' : 'Create Store & Launch'}
                    </button>
                </form>

                <div className="mt-4 text-center text-xs text-slate-500">
                    <Link href="/saas/pricing" className="text-emerald-600 hover:underline">
                        {ar ? 'مقارنة الباقات' : 'Compare plans'}
                    </Link>
                </div>
            </div>
        </div>
    );
}
