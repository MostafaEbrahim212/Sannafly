import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import SuperAdminLayout from '@/Layouts/SuperAdminLayout';
import { useTranslation } from '@/lib/i18n';
import { saasStatusBadge, saasStatusLabel } from '@/lib/saasStatus';

interface Props {
    tenant: any;
    usage: Record<string, { used: number; limit: number; unlimited: boolean }>;
    plans: any[];
}

const METRIC_LABELS: Record<string, { ar: string; en: string }> = {
    max_products: { ar: 'المنتجات', en: 'Products' },
    max_orders_per_month: { ar: 'الطلبات الشهرية', en: 'Monthly Orders' },
    max_staff: { ar: 'فريق العمل', en: 'Staff Accounts' },
    max_custom_domains: { ar: 'النطاقات الخاصة', en: 'Custom Domains' },
};

export default function Show({ tenant, usage, plans }: Props) {
    const { locale } = useTranslation();
    const ar = locale === 'ar';
    const [planId, setPlanId] = useState<number>(tenant.plan_id ?? plans[0]?.id ?? 0);
    const [billingCycle, setBillingCycle] = useState<'monthly' | 'yearly'>('monthly');
    const [extendDays, setExtendDays] = useState<number>(30);

    const changePlan = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(`/super-admin/tenants/${tenant.id}/change-plan`, { plan_id: planId, billing_cycle: billingCycle });
    };

    const extend = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(`/super-admin/tenants/${tenant.id}/extend`, { days: extendDays });
    };

    return (
        <SuperAdminLayout title={`${tenant.name} (${tenant.subdomain})`}>
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <div className="text-sm text-slate-500">
                        {ar ? 'الحالة الحالية' : 'Current Status'}:{' '}
                        <span className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${saasStatusBadge(tenant.status)}`}>
                            {saasStatusLabel(tenant.status, locale)}
                        </span>
                    </div>
                    <div className="text-xs text-slate-500">{tenant.owner?.email} • {tenant.custom_domain || tenant.subdomain}</div>
                </div>
                <div className="flex flex-wrap gap-2">
                    <button onClick={() => router.post(`/super-admin/tenants/${tenant.id}/activate`)} className="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white">
                        {ar ? 'تفعيل' : 'Activate'}
                    </button>
                    <button onClick={() => router.post(`/super-admin/tenants/${tenant.id}/suspend`)} className="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-medium text-white">
                        {ar ? 'إيقاف مؤقت' : 'Suspend'}
                    </button>
                    <button onClick={() => router.post(`/super-admin/tenants/${tenant.id}/archive`)} className="rounded-lg bg-slate-700 px-3 py-1.5 text-xs font-medium text-white">
                        {ar ? 'أرشفة' : 'Archive'}
                    </button>
                </div>
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {Object.entries(usage).map(([metric, info]) => (
                    <div key={metric} className="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <div className="text-xs font-medium text-slate-500">{METRIC_LABELS[metric]?.[ar ? 'ar' : 'en'] ?? metric}</div>
                        <div className="mt-1 text-xl font-bold">
                            {info.used} / {info.unlimited ? (ar ? 'غير محدود' : '∞') : info.limit}
                        </div>
                    </div>
                ))}
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <form onSubmit={changePlan} className="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="font-semibold">{ar ? 'تغيير الباقة' : 'Switch Plan'}</h2>
                    <div className="flex flex-wrap gap-2">
                        <select value={planId} onChange={(e) => setPlanId(Number(e.target.value))} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                            {plans.map((p) => (
                                <option key={p.id} value={p.id}>{ar ? p.name_ar || p.name : p.name}</option>
                            ))}
                        </select>
                        <select value={billingCycle} onChange={(e) => setBillingCycle(e.target.value as 'monthly' | 'yearly')} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                            <option value="monthly">{ar ? 'شهري' : 'Monthly'}</option>
                            <option value="yearly">{ar ? 'سنوي' : 'Yearly'}</option>
                        </select>
                        <button type="submit" className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white">
                            {ar ? 'تحديث الباقة' : 'Apply Plan'}
                        </button>
                    </div>
                </form>

                <form onSubmit={extend} className="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="font-semibold">{ar ? 'تمديد الاشتراك يدوياً' : 'Manual Extension'}</h2>
                    <div className="flex items-center gap-2">
                        <input type="number" min={1} max={3650} value={extendDays} onChange={(e) => setExtendDays(Number(e.target.value))} className="w-28 rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                        <span className="text-sm text-slate-500">{ar ? 'يوم' : 'days'}</span>
                        <button type="submit" className="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white">
                            {ar ? 'تمديد' : 'Extend'}
                        </button>
                    </div>
                </form>
            </div>
        </SuperAdminLayout>
    );
}
