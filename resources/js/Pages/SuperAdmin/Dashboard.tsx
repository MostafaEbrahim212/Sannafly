import React from 'react';
import { Link } from '@inertiajs/react';
import { Building2, CheckCircle2, Clock, CreditCard, PauseCircle, XCircle } from 'lucide-react';
import SuperAdminLayout from '@/Layouts/SuperAdminLayout';
import { useTranslation } from '@/lib/i18n';
import { saasStatusBadge, saasStatusLabel } from '@/lib/saasStatus';

interface Props {
    stats: {
        total_tenants: number;
        active_tenants: number;
        trial_tenants: number;
        suspended_tenants: number;
        expired_tenants: number;
        total_plans: number;
        paid_revenue: number;
        pending_payments: number;
    };
    recentTenants: any[];
    recentPayments: any[];
    planDistribution: any[];
}

export default function Dashboard({ stats, recentTenants, recentPayments, planDistribution }: Props) {
    const { locale } = useTranslation();
    const ar = locale === 'ar';

    const cards = [
        { label: ar ? 'إجمالي المتاجر' : 'Total Tenants', value: stats.total_tenants, icon: Building2, tone: 'text-sky-600' },
        { label: ar ? 'المتاجر النشطة' : 'Active Tenants', value: stats.active_tenants, icon: CheckCircle2, tone: 'text-emerald-600' },
        { label: ar ? 'فترة تجريبية' : 'In Trial', value: stats.trial_tenants, icon: Clock, tone: 'text-amber-600' },
        { label: ar ? 'موقوفة / منتهية' : 'Suspended / Expired', value: stats.suspended_tenants + stats.expired_tenants, icon: PauseCircle, tone: 'text-rose-600' },
        { label: ar ? 'الإيرادات المحصلة' : 'Collected Revenue', value: `${stats.paid_revenue.toLocaleString()} EGP`, icon: CreditCard, tone: 'text-emerald-600' },
        { label: ar ? 'مدفوعات قيد المراجعة' : 'Pending Payments', value: stats.pending_payments, icon: XCircle, tone: 'text-indigo-600' },
    ];

    return (
        <SuperAdminLayout title={ar ? 'لوحة تحكم المنصة' : 'Platform Overview'}>
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {cards.map((c) => {
                    const Icon = c.icon;
                    return (
                        <div key={c.label} className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div className="flex items-center justify-between">
                                <span className="text-sm font-medium text-slate-500 dark:text-slate-400">{c.label}</span>
                                <Icon className={`h-5 w-5 ${c.tone}`} />
                            </div>
                            <div className="mt-2 text-2xl font-bold">{c.value}</div>
                        </div>
                    );
                })}
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div className="mb-4 flex items-center justify-between">
                        <h2 className="font-semibold">{ar ? 'أحدث المتاجر' : 'Recent Tenants'}</h2>
                        <Link href="/super-admin/tenants" className="text-sm text-emerald-600 hover:underline">
                            {ar ? 'عرض الكل' : 'View all'}
                        </Link>
                    </div>
                    <div className="divide-y divide-slate-100 dark:divide-slate-800">
                        {recentTenants.map((t) => (
                            <div key={t.id} className="flex items-center justify-between py-2.5 text-sm">
                                <div>
                                    <Link href={`/super-admin/tenants/${t.id}`} className="font-medium hover:text-emerald-600">
                                        {t.name}
                                    </Link>
                                    <div className="text-xs text-slate-500">{t.subdomain} • {ar ? t.plan?.name_ar || t.plan?.name : t.plan?.name}</div>
                                </div>
                                <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${saasStatusBadge(t.status)}`}>
                                    {saasStatusLabel(t.status, locale)}
                                </span>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div className="mb-4 flex items-center justify-between">
                        <h2 className="font-semibold">{ar ? 'توزيع الباقات' : 'Plan Distribution'}</h2>
                        <Link href="/super-admin/plans" className="text-sm text-emerald-600 hover:underline">
                            {ar ? 'إدارة الباقات' : 'Manage plans'}
                        </Link>
                    </div>
                    <div className="space-y-3">
                        {planDistribution.map((p) => (
                            <div key={p.id} className="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm dark:border-slate-800">
                                <div>
                                    <div className="font-medium">{ar ? p.name_ar || p.name : p.name}</div>
                                    <div className="text-xs text-slate-500">{p.monthly_price} {p.currency}/{ar ? 'شهر' : 'mo'}</div>
                                </div>
                                <span className="font-semibold text-emerald-600">{p.tenants_count} {ar ? 'متجر' : 'stores'}</span>
                            </div>
                        ))}
                    </div>
                </div>
            </div>

            {recentPayments.length > 0 && (
                <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div className="mb-4 flex items-center justify-between">
                        <h2 className="font-semibold">{ar ? 'أحدث عمليات الدفع' : 'Recent Subscription Payments'}</h2>
                        <Link href="/super-admin/billing" className="text-sm text-emerald-600 hover:underline">
                            {ar ? 'السجل الكامل' : 'Full billing'}
                        </Link>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-slate-200 text-start text-xs text-slate-500 dark:border-slate-800">
                                    <th className="py-2">{ar ? 'المتجر' : 'Tenant'}</th>
                                    <th className="py-2">{ar ? 'الباقة' : 'Plan'}</th>
                                    <th className="py-2">{ar ? 'المبلغ' : 'Amount'}</th>
                                    <th className="py-2">{ar ? 'الحالة' : 'Status'}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                {recentPayments.map((pay) => (
                                    <tr key={pay.id}>
                                        <td className="py-2">{pay.tenant?.name}</td>
                                        <td className="py-2">{ar ? pay.plan?.name_ar || pay.plan?.name : pay.plan?.name}</td>
                                        <td className="py-2">{pay.amount} {pay.currency}</td>
                                        <td className="py-2">
                                            <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${saasStatusBadge(pay.status)}`}>
                                                {saasStatusLabel(pay.status, locale)}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}
        </SuperAdminLayout>
    );
}
