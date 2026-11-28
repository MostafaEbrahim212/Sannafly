import React, { PropsWithChildren } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { Building2, CreditCard, Globe, Layers, LayoutDashboard, LogOut, Settings } from 'lucide-react';
import { useTranslation } from '@/lib/i18n';
import type { PageProps } from '@/types';

interface SuperAdminLayoutProps extends PropsWithChildren {
    title: string;
}

export default function SuperAdminLayout({ title, children }: SuperAdminLayoutProps) {
    const { auth } = usePage<PageProps>().props;
    const { locale, dir } = useTranslation();
    const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';

    const nav = [
        { href: '/super-admin', label: locale === 'ar' ? 'لوحة المنصة' : 'Overview', icon: LayoutDashboard, exact: true },
        { href: '/super-admin/tenants', label: locale === 'ar' ? 'المتاجر' : 'Tenants', icon: Building2 },
        { href: '/super-admin/plans', label: locale === 'ar' ? 'الباقات' : 'Plans', icon: Layers },
        { href: '/super-admin/billing', label: locale === 'ar' ? 'الفواتير والمدفوعات' : 'Billing', icon: CreditCard },
        { href: '/super-admin/settings', label: locale === 'ar' ? 'إعدادات المنصة' : 'Platform Settings', icon: Settings },
    ];

    return (
        <div dir={dir} className="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <Head title={`${title} — Sannafly SaaS`} />
            <div className="flex min-h-screen flex-col md:flex-row">
                <aside className="w-full border-b border-slate-200 bg-slate-900 text-slate-100 md:w-64 md:border-b-0 md:border-e dark:border-slate-800">
                    <div className="flex items-center justify-between border-b border-slate-800 px-5 py-4">
                        <div className="flex items-center gap-2.5">
                            <Globe className="h-6 w-6 text-emerald-400" />
                            <div>
                                <div className="text-sm font-bold tracking-tight">Sannafly SaaS</div>
                                <div className="text-[11px] text-slate-400">{locale === 'ar' ? 'إدارة المنصة' : 'Super Admin'}</div>
                            </div>
                        </div>
                    </div>

                    <nav className="space-y-1 p-3">
                        {nav.map((item) => {
                            const Icon = item.icon;
                            const active = item.exact ? currentPath === item.href : currentPath.startsWith(item.href);
                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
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

                <main className="flex-1 p-6 lg:p-8">
                    <div className="mx-auto max-w-7xl space-y-6">
                        <h1 className="text-2xl font-bold tracking-tight">{title}</h1>
                        {children}
                    </div>
                </main>
            </div>
        </div>
    );
}
