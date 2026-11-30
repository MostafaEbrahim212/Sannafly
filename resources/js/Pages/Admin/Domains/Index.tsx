import React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import { useTranslation } from '@/lib/i18n';

interface Props {
    domains: any[];
    allowCustomDomains: boolean;
    quota: { used: number; limit: number };
    platformDomain: string;
}

export default function Index({ domains, allowCustomDomains, quota, platformDomain }: Props) {
    const { locale } = useTranslation();
    const ar = locale === 'ar';
    const form = useForm({ domain: '' });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/admin/domains', { onSuccess: () => form.reset() });
    };

    return (
        <AdminLayout>
            <Head title={ar ? 'نطاقات المتجر' : 'Store Domains'} />
            <div className="space-y-6">
                <div className="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h1 className="text-xl font-bold">{ar ? 'النطاقات الخاصة والدومين' : 'Custom Domains & DNS'}</h1>
                    <p className="mt-1 text-sm text-slate-500">
                        {ar ? `الاستخدام: ${quota.used} / ${quota.limit < 0 ? '∞' : quota.limit}` : `Usage: ${quota.used} / ${quota.limit < 0 ? '∞' : quota.limit}`}
                    </p>

                    {allowCustomDomains ? (
                        <div>
                            <form onSubmit={submit} className="mt-4 flex flex-wrap gap-2">
                                <input
                                    value={form.data.domain}
                                    onChange={(e) => form.setData('domain', e.target.value)}
                                    placeholder="shop.example.com"
                                    className="min-w-[260px] flex-1 rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                                    required
                                />
                                <button type="submit" disabled={form.processing} className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white">
                                    {ar ? 'إضافة دومين' : 'Add Domain'}
                                </button>
                            </form>
                            {form.errors.domain && <p className="mt-1.5 text-xs text-rose-500">{form.errors.domain}</p>}
                        </div>
                    ) : (
                        <p className="mt-3 text-sm text-amber-600">
                            {ar ? 'الدومين الخاص غير متاح في باقتك الحالية.' : 'Custom domains are not enabled on your current plan.'}
                        </p>
                    )}
                </div>

                <div className="rounded-xl border border-slate-200 bg-white p-5 text-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="font-semibold">{ar ? 'إعداد DNS و SSL' : 'DNS & SSL Setup Guide'}</h2>
                    <p className="mt-1 text-slate-600 dark:text-slate-400">
                        {ar
                            ? `أضف سجل CNAME يشير إلى ${platformDomain} ثم أضف سجل TXT للتحقق من الملكية، وبعدها فعّل شهادة SSL من لوحة الاستضافة أو Cloudflare.`
                            : `Point a CNAME record to ${platformDomain}, add the TXT verification record below, then enable SSL/TLS on your web server or Cloudflare.`}
                    </p>
                </div>

                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <table className="w-full text-sm">
                        <thead className="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/50">
                            <tr>
                                <th className="px-4 py-3 text-start">{ar ? 'النطاق' : 'Domain'}</th>
                                <th className="px-4 py-3 text-start">{ar ? 'رمز TXT' : 'Verification TXT'}</th>
                                <th className="px-4 py-3 text-start">{ar ? 'الحالة' : 'Status'}</th>
                                <th className="px-4 py-3 text-end">{ar ? 'إجراءات' : 'Actions'}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                            {domains.map((d) => (
                                <tr key={d.id}>
                                    <td className="px-4 py-3 font-medium">
                                        {d.domain} {d.is_primary && <span className="ms-1 rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] text-emerald-700">{ar ? 'أساسي' : 'Primary'}</span>}
                                    </td>
                                    <td className="px-4 py-3 font-mono text-xs">{d.verification_token || '—'}</td>
                                    <td className="px-4 py-3">{d.is_verified ? (ar ? 'موثق' : 'Verified') : (ar ? 'بانتظار التحقق' : 'Pending DNS')}</td>
                                    <td className="px-4 py-3 text-end space-x-2">
                                        {!d.is_verified && (
                                            <button onClick={() => router.post(`/admin/domains/${d.id}/verify`)} className="rounded bg-sky-600 px-2.5 py-1 text-xs text-white">
                                                {ar ? 'تحقق الآن' : 'Verify DNS'}
                                            </button>
                                        )}
                                        {d.is_verified && !d.is_primary && (
                                            <button onClick={() => router.post(`/admin/domains/${d.id}/primary`)} className="rounded bg-emerald-600 px-2.5 py-1 text-xs text-white">
                                                {ar ? 'تعيين كأساسي' : 'Set Primary'}
                                            </button>
                                        )}
                                        <button onClick={() => router.delete(`/admin/domains/${d.id}`)} className="rounded bg-rose-600 px-2.5 py-1 text-xs text-white">
                                            {ar ? 'حذف' : 'Remove'}
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AdminLayout>
    );
}
