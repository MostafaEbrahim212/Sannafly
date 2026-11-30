import React, { useEffect } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Languages, Lock, ShieldCheck } from 'lucide-react';
import BrandLogo from '@/Components/BrandLogo';
import ThemeToggle from '@/Components/ThemeToggle';
import { useColorMode } from '@/lib/colorMode';
import { useTranslation } from '@/lib/i18n';
import type { PageProps } from '@/types';

export default function Login({ isAdminLogin = false }: { isAdminLogin?: boolean }) {
    const { t, dir, locale } = useTranslation();
    const { mode, isDark, setMode } = useColorMode();
    const demoMode = Boolean((usePage<PageProps>().props as any).demoMode);

    useEffect(() => {
        document.documentElement.dir = dir;
        document.documentElement.lang = locale;
    }, [dir, locale]);
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(isAdminLogin ? '/admin/login' : '/login');
    };

    return (
        <div dir={dir} className={`min-h-screen flex flex-col items-center justify-center px-4 ${isAdminLogin ? 'bg-slate-100 dark:bg-slate-950' : 'bg-slate-100 dark:bg-slate-950'}`}>
            <Head title={isAdminLogin ? (locale === 'ar' ? 'دخول الإدارة' : 'Admin Sign In') : t('login')} />
            <div className="mb-4 flex items-center gap-2">
                <a
                    href={`/locale/${locale === 'ar' ? 'en' : 'ar'}`}
                    className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                >
                    <Languages className="h-3.5 w-3.5" />
                    <span>{locale === 'ar' ? 'English' : 'العربية'}</span>
                </a>
                <ThemeToggle mode={mode} isDark={isDark} onChange={setMode} locale={locale} variant="segmented" />
            </div>
            <div className="w-full max-w-md bg-white dark:bg-slate-900 dark:text-slate-100 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 p-8">
                <div className="flex items-center justify-center mb-4">
                    <BrandLogo variant="light" size="lg" />
                </div>

                <h1 className="text-xl font-bold text-center mb-1">
                    {isAdminLogin ? (locale === 'ar' ? 'تسجيل دخول الإدارة' : 'Admin Portal') : t('login')}
                </h1>
                {isAdminLogin && (
                    <p className="text-xs text-slate-500 text-center mb-6">
                        {locale === 'ar' ? 'منطقة مخصصة للمشرفين والموظفين فقط' : 'Restricted to authorized administrators and staff'}
                    </p>
                )}

                {isAdminLogin && demoMode && (
                    <div className="mb-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs space-y-2">
                        <div className="font-bold flex items-center gap-1.5">
                            <ShieldCheck className="w-4 h-4 text-amber-700" />
                            <span>{locale === 'ar' ? 'وضع العرض التجريبي مفعّل' : 'Demo Mode Active'}</span>
                        </div>
                        <button
                            type="button"
                            onClick={() => router.post('/demo/login-admin')}
                            className="w-full py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold"
                        >
                            {locale === 'ar' ? 'دخول فوري كـ Demo Reviewer' : 'One-Click Demo Reviewer Login'}
                        </button>
                    </div>
                )}

                <form onSubmit={submit} className="space-y-4 mt-4">
                    <div>
                        <label className="block text-sm font-medium text-slate-700 mb-1">{t('email')}</label>
                        <input
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            className="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"
                            required
                            autoFocus
                        />
                        {errors.email && <p className="text-xs text-red-600 mt-1">{errors.email}</p>}
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-slate-700 mb-1">{t('password')}</label>
                        <input
                            type="password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            className="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"
                            required
                        />
                        {errors.password && <p className="text-xs text-red-600 mt-1">{errors.password}</p>}
                    </div>

                    <div className="flex items-center justify-between text-xs sm:text-sm">
                        <label className="flex items-center gap-2 text-slate-600">
                            <input
                                type="checkbox"
                                checked={data.remember}
                                onChange={(e) => setData('remember', e.target.checked)}
                                className="rounded border-slate-300 text-teal-600"
                            />
                            <span>{t('remember_me')}</span>
                        </label>
                        <Link
                            href={isAdminLogin ? '/admin/forgot-password' : '/forgot-password'}
                            className="text-teal-700 font-semibold hover:underline"
                        >
                            {locale === 'ar' ? 'نسيت كلمة المرور؟' : 'Forgot password?'}
                        </Link>
                    </div>

                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-semibold text-sm disabled:opacity-60"
                    >
                        <Lock className="w-4 h-4" />
                        <span>{t('login')}</span>
                    </button>
                </form>

                <div className="mt-6 flex items-center justify-between text-xs">
                    <Link href="/" className="text-slate-500 hover:text-slate-800">
                        ← {t('storefront')}
                    </Link>
                    {!isAdminLogin && (
                        <Link href="/register" className="text-teal-700 font-semibold hover:underline">
                            {locale === 'ar' ? 'إنشاء حساب جديد' : 'Create an account'}
                        </Link>
                    )}
                </div>
            </div>
        </div>
    );
}
