import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import { useTranslation } from '@/lib/i18n';
import { saasStatusBadge, saasStatusLabel } from '@/lib/saasStatus';

interface Props {
    tenant: any;
    usage: Record<string, { used: number; limit: number; unlimited: boolean }>;
    plans: any[];
    payments: any[];
    manualBankInstructions: string;
}

const METRIC_LABELS: Record<string, { ar: string; en: string }> = {
    max_products: { ar: 'المنتجات', en: 'Products' },
    max_orders_per_month: { ar: 'الطلبات الشهرية', en: 'Monthly Orders' },
    max_staff: { ar: 'فريق العمل', en: 'Staff Accounts' },
    max_custom_domains: { ar: 'النطاقات الخاصة', en: 'Custom Domains' },
};

export default function Index({ tenant, usage, plans, payments, manualBankInstructions }: Props) {
    const { locale } = useTranslation();
    const ar = locale === 'ar';
    const [billingCycle, setBillingCycle] = useState<'monthly' | 'yearly'>('monthly');

    const requestUpgrade = (planId: number) => {
        router.post('/admin/subscription/upgrade', { plan_id: planId, billing_cycle: billingCycle, gateway: 'manual_bank' });
    };

    return (
        <AdminLayout>
            <Head title={ar ? 'الاشتراك والاستهلاك' : 'Subscription & Usage'} />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div>
                        <h1 className="text-xl font-bold">{ar ? 'اشتراك المتجر' : 'Store Subscription'}</h1>
                        <p className="mt-1 text-sm text-slate-500">
                            {ar ? 'الباقة الحالية' : 'Current Plan'}: <strong>{ar ? tenant.plan?.name_ar || tenant.plan?.name : tenant.plan?.name}</strong> •{' '}
                            <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${saasStatusBadge(tenant.active_subscription?.status ?? tenant.status)}`}>
                                {saasStatusLabel(tenant.active_subscription?.status ?? tenant.status, locale)}
                            </span>
                        </p>
                    </div>
                    <button onClick={() => router.post('/admin/subscription/cancel')} className="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">
                        {ar ? 'إلغاء الاشتراك' : 'Cancel Subscription'}
                    </button>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {Object.entries(usage).map(([metric, info]) => {
                        const pct = info.unlimited || info.limit <= 0 ? 0 : Math.min(100, Math.round((info.used / info.limit) * 100));
                        return (
                            <div key={metric} className="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                                <div className="text-xs font-medium text-slate-500">{METRIC_LABELS[metric]?.[ar ? 'ar' : 'en'] ?? metric}</div>
                                <div className="mt-1 text-lg font-bold">
                                    {info.used} / {info.unlimited ? '∞' : info.limit}
                                </div>
                                {!info.unlimited && (
                                    <div className="mt-2 h-1.5 w-full rounded-full bg-slate-100 dark:bg-slate-800">
                                        <div className="h-1.5 rounded-full bg-emerald-600" style={{ width: `${pct}%` }} />
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>

                {manualBankInstructions && (
                    <div className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/30 dark:text-amber-200">
                        <strong>{ar ? 'تعليمات التحويل البنكي:' : 'Bank Transfer Instructions:'}</strong>
                        <p className="mt-1 whitespace-pre-line">{manualBankInstructions}</p>
                    </div>
                )}

                <div className="flex items-center justify-between">
                    <h2 className="text-lg font-semibold">{ar ? 'ترقية أو تغيير الباقة' : 'Upgrade or Change Plan'}</h2>
                    <select value={billingCycle} onChange={(e) => setBillingCycle(e.target.value as 'monthly' | 'yearly')} className="rounded-lg border px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-900">
                        <option value="monthly">{ar ? 'فوترة شهرية' : 'Monthly'}</option>
                        <option value="yearly">{ar ? 'فوترة سنوية' : 'Yearly'}</option>
                    </select>
                </div>

                <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                    {plans.map((p) => (
                        <div key={p.id} className="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                            <h3 className="font-bold">{ar ? p.name_ar || p.name : p.name}</h3>
                            <div className="mt-2 text-2xl font-bold">
                                {billingCycle === 'yearly' ? p.yearly_price : p.monthly_price} <span className="text-xs font-normal text-slate-500">{p.currency}</span>
                            </div>
                            <button
                                onClick={() => requestUpgrade(p.id)}
                                disabled={p.id === tenant.plan_id}
                                className="mt-4 w-full rounded-lg bg-emerald-600 py-2 text-sm font-medium text-white disabled:opacity-50"
                            >
                                {p.id === tenant.plan_id ? (ar ? 'الباقة الحالية' : 'Current Plan') : (ar ? 'طلب الترقية' : 'Request Upgrade')}
                            </button>
                        </div>
                    ))}
                </div>

                {payments.length > 0 && (
                    <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <h2 className="mb-3 font-semibold">{ar ? 'سجل المدفوعات' : 'Payment History'}</h2>
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-start text-xs text-slate-500">
                                    <th className="py-2">{ar ? 'المرجع' : 'Reference'}</th>
                                    <th className="py-2">{ar ? 'الباقة' : 'Plan'}</th>
                                    <th className="py-2">{ar ? 'المبلغ' : 'Amount'}</th>
                                    <th className="py-2">{ar ? 'الحالة' : 'Status'}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {payments.map((pay) => (
                                    <tr key={pay.id} className="border-b border-slate-100 dark:border-slate-800">
                                        <td className="py-2 font-mono text-xs">{pay.transaction_reference}</td>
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
                )}
            </div>
        </AdminLayout>
    );
}
