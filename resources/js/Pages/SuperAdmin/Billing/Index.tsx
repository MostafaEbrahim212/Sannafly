import React from 'react';
import { router } from '@inertiajs/react';
import SuperAdminLayout from '@/Layouts/SuperAdminLayout';
import { useTranslation } from '@/lib/i18n';
import { saasStatusBadge, saasStatusLabel } from '@/lib/saasStatus';

interface Props {
    payments: { data: any[] };
    summary: { paid_total: number; pending_count: number; failed_count: number };
}

export default function Index({ payments, summary }: Props) {
    const { locale } = useTranslation();
    const ar = locale === 'ar';

    return (
        <SuperAdminLayout title={ar ? 'فواتير ومدفوعات الاشتراكات' : 'Subscription Billing'}>
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div className="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    <div className="text-xs text-slate-500">{ar ? 'إجمالي المحصل' : 'Total Collected'}</div>
                    <div className="mt-1 text-2xl font-bold text-emerald-600">{summary.paid_total.toLocaleString()} EGP</div>
                </div>
                <div className="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    <div className="text-xs text-slate-500">{ar ? 'قيد المراجعة' : 'Pending Review'}</div>
                    <div className="mt-1 text-2xl font-bold text-amber-600">{summary.pending_count}</div>
                </div>
                <div className="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    <div className="text-xs text-slate-500">{ar ? 'مرفوضة / فاشلة' : 'Failed / Rejected'}</div>
                    <div className="mt-1 text-2xl font-bold text-rose-600">{summary.failed_count}</div>
                </div>
            </div>

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <table className="w-full text-sm">
                    <thead className="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/50">
                        <tr>
                            <th className="px-4 py-3 text-start">{ar ? 'المتجر' : 'Tenant'}</th>
                            <th className="px-4 py-3 text-start">{ar ? 'الباقة' : 'Plan'}</th>
                            <th className="px-4 py-3 text-start">{ar ? 'المبلغ' : 'Amount'}</th>
                            <th className="px-4 py-3 text-start">{ar ? 'البوابة' : 'Gateway'}</th>
                            <th className="px-4 py-3 text-start">{ar ? 'الحالة' : 'Status'}</th>
                            <th className="px-4 py-3 text-end">{ar ? 'إجراء' : 'Action'}</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                        {payments.data.map((p) => (
                            <tr key={p.id}>
                                <td className="px-4 py-3 font-medium">{p.tenant?.name}</td>
                                <td className="px-4 py-3">{ar ? p.plan?.name_ar || p.plan?.name : p.plan?.name}</td>
                                <td className="px-4 py-3">{p.amount} {p.currency}</td>
                                <td className="px-4 py-3">{p.gateway}</td>
                                <td className="px-4 py-3">
                                    <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${saasStatusBadge(p.status)}`}>
                                        {saasStatusLabel(p.status, locale)}
                                    </span>
                                </td>
                                <td className="px-4 py-3 text-end">
                                    {p.status === 'pending' && (
                                        <div className="flex justify-end gap-2">
                                            <button onClick={() => router.post(`/super-admin/billing/${p.id}/approve`)} className="rounded bg-emerald-600 px-2.5 py-1 text-xs text-white">
                                                {ar ? 'اعتماد' : 'Approve'}
                                            </button>
                                            <button onClick={() => router.post(`/super-admin/billing/${p.id}/reject`)} className="rounded bg-rose-600 px-2.5 py-1 text-xs text-white">
                                                {ar ? 'رفض' : 'Reject'}
                                            </button>
                                        </div>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </SuperAdminLayout>
    );
}
