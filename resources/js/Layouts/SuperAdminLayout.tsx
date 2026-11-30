import React, { PropsWithChildren, useEffect, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { Bot, Building2, CreditCard, Globe, Languages, Layers, LayoutDashboard, LogOut, Menu, Settings, Sparkles, X } from 'lucide-react';
import ThemeToggle from '@/Components/ThemeToggle';
import { useColorMode } from '@/lib/colorMode';
import { useTranslation } from '@/lib/i18n';
import type { PageProps } from '@/types';

interface SuperAdminLayoutProps extends PropsWithChildren {
    title: string;
}

export default function SuperAdminLayout({ title, children }: SuperAdminLayoutProps) {
    const { auth, flash } = usePage<PageProps>().props;
    const { locale, dir } = useTranslation();
    const { mode, isDark, setMode } = useColorMode();
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';

    useEffect(() => {
        document.documentElement.dir = dir;
        document.documentElement.lang = locale;
    }, [dir, locale]);

    const nav = [
        { href: '/super-admin', label: locale === 'ar' ? 'لوحة المنصة' : 'Overview', icon: LayoutDashboard, exact: true },
        { href: '/super-admin/tenants', label: locale === 'ar' ? 'المتاجر' : 'Tenants', icon: Building2 },
        { href: '/super-admin/plans', label: locale === 'ar' ? 'الباقات' : 'Plans', icon: Layers },
        { href: '/super-admin/billing', label: locale === 'ar' ? 'الفواتير والمدفوعات' : 'Billing', icon: CreditCard },
        { href: '/super-admin/ai', label: locale === 'ar' ? 'مركز الذكاء الاصطناعي' : 'AI Control Center', icon: Sparkles },
        { href: '/super-admin/ai/copilot', label: locale === 'ar' ? 'المساعد التنفيذي' : 'AI Copilot', icon: Bot },
        { href: '/super-admin/settings', label: locale === 'ar' ? 'إعدادات المنصة' : 'Platform Settings', icon: Settings },
    ];

    return (
        <div dir={dir} className="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <Head title={`${title} — Sannafly SaaS`} />
            <div className="flex min-h-screen flex-col md:flex-row">
                {/* Sidebar */}
                <aside
                    className={`${
                        sidebarOpen ? 'flex' : 'hidden'
                    } fixed inset-y-0 start-0 z-40 w-64 flex-col border-e border-slate-800 bg-slate-900 text-slate-100 md:static md:flex`}
                >
                    <div className="flex items-center justify-between border-b border-slate-800 px-5 py-4">
                        <div className="flex items-center gap-2.5">
                            <Globe className="h-6 w-6 text-emerald-400" />
                            <div>
                                <div className="text-sm font-bold tracking-tight">Sannafly SaaS</div>
                                <div className="text-[11px] text-slate-400">{locale === 'ar' ? 'إدارة المنصة' : 'Super Admin'}</div>
                            </div>
                        </div>
                        <button type="button" onClick={() => setSidebarOpen(false)} className="rounded p-1 text-slate-400 hover:text-white md:hidden">
                            <X className="h-5 w-5" />
                        </button>
                    </div>

                    <nav className="flex-1 space-y-1 p-3">
                        {nav.map((item) => {
                            const Icon = item.icon;
                            const active = item.exact ? currentPath === item.href : currentPath.startsWith(item.href);
                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    onClick={() => setSidebarOpen(false)}
                                    className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition ${
                                        active
                                            ? 'bg-emerald-600 text-white'
                                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                    }`}
                                >
                                    <Icon className="h-4 w-4 shrink-0" />
                                    <span>{item.label}</span>
                                </Link>
                            );
                        })}
                    </nav>

                    <div className="mt-auto border-t border-slate-800 p-4 text-xs text-slate-400">
                        <div className="mb-3 flex flex-col gap-1.5 border-b border-slate-800 pb-3">
                            <Link href="/" className="text-slate-300 hover:text-white">
                                {locale === 'ar' ? '← الصفحة الرئيسية للمنصة' : '← Platform Home'}
                            </Link>
                            <Link href="/saas/register" className="text-emerald-400 hover:text-emerald-300">
                                {locale === 'ar' ? '+ صفحة تسجيل متجر جديد' : '+ Public Store Signup'}
                            </Link>
                        </div>
                        <div className="font-medium text-slate-200">{auth?.user?.name}</div>
                        <div className="truncate">{auth?.user?.email}</div>
                        <Link
                            href="/super-admin/logout"
                            method="post"
                            as="button"
                            className="mt-3 inline-flex items-center gap-1.5 text-rose-400 hover:text-rose-300"
                        >
                            <LogOut className="h-3.5 w-3.5" />
                            <span>{locale === 'ar' ? 'تسجيل الخروج' : 'Sign Out'}</span>
                        </Link>
                    </div>
                </aside>

                {/* Main Content */}
                <div className="flex flex-1 flex-col">
                    <header className="sticky top-0 z-30 flex items-center justify-between gap-4 border-b border-slate-200 bg-white/90 px-6 py-3.5 backdrop-blur dark:border-slate-800 dark:bg-slate-900/90">
                        <div className="flex items-center gap-3">
                            <button
                                type="button"
                                onClick={() => setSidebarOpen(true)}
                                className="rounded-lg border border-slate-200 p-1.5 text-slate-600 md:hidden dark:border-slate-700 dark:text-slate-300"
                            >
                                <Menu className="h-5 w-5" />
                            </button>
                            <h1 className="text-xl font-bold tracking-tight">{title}</h1>
                        </div>

                        <div className="flex items-center gap-2.5">
                            <a
                                href={`/locale/${locale === 'ar' ? 'en' : 'ar'}`}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                            >
                                <Languages className="h-3.5 w-3.5" />
                                <span>{locale === 'ar' ? 'English' : 'العربية'}</span>
                            </a>

                            <ThemeToggle mode={mode} isDark={isDark} onChange={setMode} locale={locale} variant="segmented" />
                        </div>
                    </header>

                    <main className="flex-1 p-6 lg:p-8">
                        <div className="mx-auto max-w-7xl space-y-6">
                            {flash?.success && (
                                <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-sm font-medium text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    {flash.success}
                                </div>
                            )}
                            {flash?.error && (
                                <div className="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-sm font-medium text-rose-800 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-300">
                                    {flash.error}
                                </div>
                            )}
                            {children}
                        </div>
                    </main>
                </div>
            </div>
        </div>
    );
}
