import React, { useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import SuperAdminLayout from '@/Layouts/SuperAdminLayout';
import { useTranslation } from '@/lib/i18n';

interface Props {
    plans: any[];
}

export default function Index({ plans }: Props) {
    const { locale } = useTranslation();
    const ar = locale === 'ar';
    const [showNew, setShowNew] = useState(false);

    const form = useForm({
        name: '',
        name_ar: '',
        slug: '',
        monthly_price: 299,
        yearly_price: 2990,
        currency: 'EGP',
        trial_days: 14,
        is_active: true,
        sort_order: plans.length + 1,
        features: {
            max_products: '100',
            max_orders_per_month: '500',
            max_staff: '3',
            max_custom_domains: '1',
        },
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/super-admin/plans', {
            onSuccess: () => {
                setShowNew(false);
                form.reset();
            },
        });
    };

    const toggleActive = (plan: any) => {
        router.put(`/super-admin/plans/${plan.id}`, {
            ...plan,
            is_active: !plan.is_active,
        });
    };

    return (
        <SuperAdminLayout title={ar ? 'إدارة الباقات والحدود' : 'Plans & Feature Limits'}>
            <div className="flex justify-end">
                <button onClick={() => setShowNew(!showNew)} className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white">
                    {ar ? '+ باقة جديدة' : '+ New Plan'}
                </button>
            </div>

            {showNew && (
                <form onSubmit={submit} className="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-5 md:grid-cols-4 dark:border-slate-800 dark:bg-slate-900">
                    <input placeholder="Name (EN)" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                    <input placeholder="الاسم (AR)" value={form.data.name_ar} onChange={(e) => form.setData('name_ar', e.target.value)} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                    <input placeholder="slug" value={form.data.slug} onChange={(e) => form.setData('slug', e.target.value)} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                    <input type="number" placeholder="Monthly Price" value={form.data.monthly_price} onChange={(e) => form.setData('monthly_price', Number(e.target.value))} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                    <input type="number" placeholder="Yearly Price" value={form.data.yearly_price} onChange={(e) => form.setData('yearly_price', Number(e.target.value))} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                    <input placeholder="Max Products (-1=∞)" value={form.data.features.max_products} onChange={(e) => form.setData('features', { ...form.data.features, max_products: e.target.value })} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                    <input placeholder="Max Orders/Mo (-1=∞)" value={form.data.features.max_orders_per_month} onChange={(e) => form.setData('features', { ...form.data.features, max_orders_per_month: e.target.value })} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                    <input placeholder="Max Staff (-1=∞)" value={form.data.features.max_staff} onChange={(e) => form.setData('features', { ...form.data.features, max_staff: e.target.value })} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                    <div className="md:col-span-4 flex justify-end gap-2">
                        <button type="submit" disabled={form.processing} className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white">
                            {ar ? 'حفظ الباقة' : 'Save Plan'}
                        </button>
                    </div>
                </form>
            )}

            <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                {plans.map((p) => (
                    <div key={p.id} className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-start justify-between">
                            <div>
                                <h3 className="text-lg font-bold">{ar ? p.name_ar || p.name : p.name}</h3>
                                <div className="text-xs text-slate-500">{p.slug} • {p.tenants_count} {ar ? 'متجر' : 'tenants'}</div>
                            </div>
                            <button onClick={() => toggleActive(p)} className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${p.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'}`}>
                                {p.is_active ? (ar ? 'نشطة' : 'Active') : (ar ? 'معطلة' : 'Inactive')}
                            </button>
                        </div>
                        <div className="mt-3 text-2xl font-bold">{p.monthly_price} <span className="text-sm font-normal text-slate-500">{p.currency}/{ar ? 'شهر' : 'mo'}</span></div>
                        <ul className="mt-4 space-y-1 text-xs text-slate-600 dark:text-slate-400">
                            {(p.features ?? []).map((f: any) => (
                                <li key={f.id} className="flex justify-between border-b border-slate-100 py-1 dark:border-slate-800">
                                    <span>{f.key}</span>
                                    <span className="font-semibold">{f.value === '-1' ? '∞' : f.value}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                ))}
            </div>
        </SuperAdminLayout>
    );
}
