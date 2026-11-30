import React, { useState } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import SuperAdminLayout from '@/Layouts/SuperAdminLayout';
import { useTranslation } from '@/lib/i18n';
import { saasStatusBadge, saasStatusLabel } from '@/lib/saasStatus';

interface Props {
    tenants: { data: any[]; links: any[] };
    plans: any[];
    filters: { search?: string; status?: string; plan_id?: string };
}

export default function Index({ tenants, plans, filters }: Props) {
    const { locale } = useTranslation();
    const ar = locale === 'ar';
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [showCreate, setShowCreate] = useState(false);

    const form = useForm({
        name: '',
        subdomain: '',
        plan_id: plans[0]?.id ?? '',
        owner_name: '',
        owner_email: '',
        owner_password: '',
        trial_days: 14,
    });

    const applyFilters = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/super-admin/tenants', { search, status }, { preserveState: true });
    };

    const submitCreate = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/super-admin/tenants', {
            onSuccess: () => {
                setShowCreate(false);
                form.reset();
            },
        });
    };

    return (
        <SuperAdminLayout title={ar ? 'إدارة المتاجر المشتركة' : 'Tenants Management'}>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <form onSubmit={applyFilters} className="flex flex-wrap items-center gap-2">
                    <input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder={ar ? 'بحث بالاسم أو النطاق...' : 'Search name or domain...'}
                        className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
                    />
                    <select
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
                    >
                        <option value="">{ar ? 'كل الحالات' : 'All Statuses'}</option>
                        <option value="active">{ar ? 'نشط' : 'Active'}</option>
                        <option value="pending">{ar ? 'معلق' : 'Pending'}</option>
                        <option value="suspended">{ar ? 'موقوف' : 'Suspended'}</option>
                        <option value="expired">{ar ? 'منتهي' : 'Expired'}</option>
                        <option value="archived">{ar ? 'مؤرشف' : 'Archived'}</option>
                    </select>
                    <button type="submit" className="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                        {ar ? 'تصفية' : 'Filter'}
                    </button>
                </form>

                <button
                    type="button"
                    onClick={() => setShowCreate(!showCreate)}
                    className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-500"
                >
                    {ar ? '+ إنشاء متجر جديد' : '+ New Tenant'}
                </button>
            </div>

            {showCreate && (
                <form onSubmit={submitCreate} className="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm md:grid-cols-3 dark:border-slate-800 dark:bg-slate-900">
                    <input
                        placeholder={ar ? 'اسم المتجر' : 'Store Name'}
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        className="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                        required
                    />
                    <input
                        placeholder={ar ? 'النطاق الفرعي (subdomain)' : 'Subdomain'}
                        value={form.data.subdomain}
                        onChange={(e) => form.setData('subdomain', e.target.value)}
                        className="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                        required
                    />
                    <select
                        value={form.data.plan_id}
                        onChange={(e) => form.setData('plan_id', Number(e.target.value))}
                        className="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                    >
                        {plans.map((p) => (
                            <option key={p.id} value={p.id}>{ar ? p.name_ar || p.name : p.name}</option>
                        ))}
                    </select>
                    <input
                        placeholder={ar ? 'اسم المالك' : 'Owner Name'}
                        value={form.data.owner_name}
                        onChange={(e) => form.setData('owner_name', e.target.value)}
                        className="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                        required
                    />
                    <input
                        type="email"
                        placeholder={ar ? 'بريد المالك' : 'Owner Email'}
                        value={form.data.owner_email}
                        onChange={(e) => form.setData('owner_email', e.target.value)}
                        className="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                        required
                    />
                    <input
                        type="password"
                        placeholder={ar ? 'كلمة المرور' : 'Password'}
                        value={form.data.owner_password}
                        onChange={(e) => form.setData('owner_password', e.target.value)}
                        className="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                        required
                    />
                    {Object.keys(form.errors).length > 0 && (
                        <div className="md:col-span-3 rounded-lg bg-rose-50 p-3 text-xs text-rose-600 dark:bg-rose-950/30">
                            {Object.values(form.errors).join(' • ')}
                        </div>
                    )}
                    <div className="md:col-span-3 flex justify-end gap-2">
                        <button type="button" onClick={() => setShowCreate(false)} className="rounded-lg border px-4 py-2 text-sm">
                            {ar ? 'إلغاء' : 'Cancel'}
                        </button>
                        <button type="submit" disabled={form.processing} className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white">
                            {ar ? 'حفظ وإنشاء' : 'Create Tenant'}
                        </button>
                    </div>
                </form>
            )}

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <table className="w-full text-sm">
                    <thead className="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/50">
                        <tr>
                            <th className="px-4 py-3 text-start">{ar ? 'المتجر' : 'Store'}</th>
                            <th className="px-4 py-3 text-start">{ar ? 'النطاق' : 'Domain'}</th>
                            <th className="px-4 py-3 text-start">{ar ? 'الباقة' : 'Plan'}</th>
                            <th className="px-4 py-3 text-start">{ar ? 'الحالة' : 'Status'}</th>
                            <th className="px-4 py-3 text-end">{ar ? 'إجراءات' : 'Actions'}</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                        {tenants.data.map((t) => (
                            <tr key={t.id}>
                                <td className="px-4 py-3 font-medium">{t.name}</td>
                                <td className="px-4 py-3 text-slate-500">{t.custom_domain || t.subdomain}</td>
                                <td className="px-4 py-3">{ar ? t.plan?.name_ar || t.plan?.name : t.plan?.name}</td>
                                <td className="px-4 py-3">
                                    <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${saasStatusBadge(t.status)}`}>
                                        {saasStatusLabel(t.status, locale)}
                                    </span>
                                </td>
                                <td className="px-4 py-3 text-end space-x-3">
                                    <a
                                        href={typeof window !== 'undefined' ? `${window.location.protocol}//${t.custom_domain || `${t.subdomain}.${window.location.hostname}`}${window.location.port ? `:${window.location.port}` : ''}` : '#'}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="text-sky-600 hover:underline"
                                    >
                                        {ar ? 'فتح المتجر' : 'Open Store'}
                                    </a>
                                    <Link href={`/super-admin/tenants/${t.id}`} className="text-emerald-600 hover:underline">
                                        {ar ? 'التفاصيل' : 'Manage'}
                                    </Link>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </SuperAdminLayout>
    );
}
