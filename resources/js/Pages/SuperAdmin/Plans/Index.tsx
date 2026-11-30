import React, { useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import { Edit3, Plus, X } from 'lucide-react';
import SuperAdminLayout from '@/Layouts/SuperAdminLayout';
import { useTranslation } from '@/lib/i18n';

interface Props {
    plans: any[];
}

const FEATURE_META: Record<string, { ar: string; en: string; type: 'number' | 'boolean' }> = {
    max_products: { ar: 'الحد الأقصى للمنتجات (-1 = غير محدود)', en: 'Max Products (-1 = Unlimited)', type: 'number' },
    max_orders_per_month: { ar: 'الطلبات الشهرية (-1 = غير محدود)', en: 'Max Monthly Orders (-1 = Unlimited)', type: 'number' },
    max_staff: { ar: 'حسابات الموظفين (-1 = غير محدود)', en: 'Max Staff (-1 = Unlimited)', type: 'number' },
    max_custom_domains: { ar: 'عدد الدومينات الخاصة (-1 = غير محدود)', en: 'Max Custom Domains (-1 = Unlimited)', type: 'number' },
    custom_domains: { ar: 'تفعيل الدومين الخاص', en: 'Custom Domains Enabled', type: 'boolean' },
    analytics: { ar: 'تفعيل تحليلات المبيعات', en: 'Advanced Analytics Enabled', type: 'boolean' },
};

const emptyFeatures = () => ({
    max_products: '50',
    max_orders_per_month: '200',
    max_staff: '2',
    max_custom_domains: '0',
    custom_domains: 'false',
    analytics: 'true',
});

export default function Index({ plans }: Props) {
    const { locale } = useTranslation();
    const ar = locale === 'ar';
    const [showModal, setShowModal] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);

    const form = useForm({
        name: '',
        name_ar: '',
        slug: '',
        description: '',
        description_ar: '',
        monthly_price: 299,
        yearly_price: 2990,
        currency: 'EGP',
        trial_days: 14,
        is_active: true,
        sort_order: plans.length + 1,
        features: emptyFeatures() as Record<string, string>,
    });

    const openCreate = () => {
        setEditingId(null);
        form.setData({
            name: '',
            name_ar: '',
            slug: '',
            description: '',
            description_ar: '',
            monthly_price: 299,
            yearly_price: 2990,
            currency: 'EGP',
            trial_days: 14,
            is_active: true,
            sort_order: plans.length + 1,
            features: emptyFeatures(),
        });
        form.clearErrors();
        setShowModal(true);
    };

    const openEdit = (plan: any) => {
        const mapped = emptyFeatures() as Record<string, string>;
        (plan.features ?? []).forEach((f: any) => {
            mapped[f.key] = String(f.value);
        });

        setEditingId(plan.id);
        form.setData({
            name: plan.name ?? '',
            name_ar: plan.name_ar ?? '',
            slug: plan.slug ?? '',
            description: plan.description ?? '',
            description_ar: plan.description_ar ?? '',
            monthly_price: Number(plan.monthly_price ?? 0),
            yearly_price: Number(plan.yearly_price ?? 0),
            currency: plan.currency ?? 'EGP',
            trial_days: Number(plan.trial_days ?? 14),
            is_active: Boolean(plan.is_active),
            sort_order: Number(plan.sort_order ?? 1),
            features: mapped,
        });
        form.clearErrors();
        setShowModal(true);
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingId !== null) {
            form.put(`/super-admin/plans/${editingId}`, {
                onSuccess: () => setShowModal(false),
            });
        } else {
            form.post('/super-admin/plans', {
                onSuccess: () => setShowModal(false),
            });
        }
    };

    const toggleActive = (plan: any) => {
        const mapped: Record<string, string> = {};
        (plan.features ?? []).forEach((f: any) => {
            mapped[f.key] = String(f.value);
        });

        router.put(`/super-admin/plans/${plan.id}`, {
            name: plan.name,
            name_ar: plan.name_ar,
            slug: plan.slug,
            description: plan.description,
            description_ar: plan.description_ar,
            monthly_price: plan.monthly_price,
            yearly_price: plan.yearly_price,
            currency: plan.currency,
            trial_days: plan.trial_days,
            is_active: !plan.is_active,
            sort_order: plan.sort_order,
            features: mapped,
        });
    };

    return (
        <SuperAdminLayout title={ar ? 'إدارة الباقات والحدود' : 'Plans & Feature Limits'}>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-slate-500">
                    {ar
                        ? 'أي تعديل في الأسعار أو الحدود (مثل عدد الطلبات أو المنتجات) يطبق فوراً على جميع المتاجر المشتركة في الباقة.'
                        : 'Any changes to prices or limits (orders, products, staff, domains) apply immediately to subscribed stores.'}
                </p>
                <button
                    type="button"
                    onClick={openCreate}
                    className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-500"
                >
                    <Plus className="h-4 w-4" />
                    <span>{ar ? 'باقة جديدة' : 'New Plan'}</span>
                </button>
            </div>

            {showModal && (
                <form onSubmit={submit} className="space-y-5 rounded-xl border border-emerald-500/40 bg-white p-6 shadow-md dark:border-emerald-700/40 dark:bg-slate-900">
                    <div className="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                        <h2 className="text-lg font-bold">
                            {editingId !== null ? (ar ? 'تعديل الباقة' : 'Edit Plan') : ar ? 'إنشاء باقة جديدة' : 'Create New Plan'}
                        </h2>
                        <button type="button" onClick={() => setShowModal(false)} className="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                            <X className="h-5 w-5" />
                        </button>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label className="mb-1 block text-xs font-medium">{ar ? 'الاسم (EN)' : 'Name (EN)'}</label>
                            <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium">{ar ? 'الاسم (AR)' : 'Name (AR)'}</label>
                            <input value={form.data.name_ar} onChange={(e) => form.setData('name_ar', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium">Slug</label>
                            <input value={form.data.slug} onChange={(e) => form.setData('slug', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium">{ar ? 'السعر الشهري' : 'Monthly Price'}</label>
                            <input type="number" step="0.01" value={form.data.monthly_price} onChange={(e) => form.setData('monthly_price', Number(e.target.value))} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium">{ar ? 'السعر السنوي' : 'Yearly Price'}</label>
                            <input type="number" step="0.01" value={form.data.yearly_price} onChange={(e) => form.setData('yearly_price', Number(e.target.value))} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                        </div>
                        <div className="grid grid-cols-2 gap-2">
                            <div>
                                <label className="mb-1 block text-xs font-medium">{ar ? 'العملة' : 'Currency'}</label>
                                <input value={form.data.currency} onChange={(e) => form.setData('currency', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium">{ar ? 'أيام التجربة' : 'Trial Days'}</label>
                                <input type="number" value={form.data.trial_days} onChange={(e) => form.setData('trial_days', Number(e.target.value))} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                            </div>
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium">{ar ? 'الوصف (AR)' : 'Description (AR)'}</label>
                            <input value={form.data.description_ar} onChange={(e) => form.setData('description_ar', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium">{ar ? 'الوصف (EN)' : 'Description (EN)'}</label>
                            <input value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                        </div>
                        <label className="flex items-center gap-2 self-end pb-2 text-sm">
                            <input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
                            <span>{ar ? 'الباقة مفعلة وتظهر للعملاء' : 'Active & visible on pricing'}</span>
                        </label>
                    </div>

                    <div className="border-t border-slate-100 pt-4 dark:border-slate-800">
                        <h3 className="mb-3 text-sm font-semibold">{ar ? 'حدود ومميزات الباقة (يتم تطبيقها برمجياً على المتاجر)' : 'Plan Limits & Feature Flags'}</h3>
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {Object.entries(FEATURE_META).map(([key, meta]) => (
                                <div key={key}>
                                    <label className="mb-1 block text-xs font-medium">{ar ? meta.ar : meta.en}</label>
                                    {meta.type === 'boolean' ? (
                                        <select
                                            value={form.data.features[key] ?? 'false'}
                                            onChange={(e) => form.setData('features', { ...form.data.features, [key]: e.target.value })}
                                            className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                                        >
                                            <option value="true">{ar ? 'مفعل (نعم)' : 'Enabled (true)'}</option>
                                            <option value="false">{ar ? 'معطل (لا)' : 'Disabled (false)'}</option>
                                        </select>
                                    ) : (
                                        <input
                                            type="number"
                                            value={form.data.features[key] ?? '0'}
                                            onChange={(e) => form.setData('features', { ...form.data.features, [key]: e.target.value })}
                                            className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                                        />
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>

                    {Object.keys(form.errors).length > 0 && (
                        <div className="rounded-lg bg-rose-50 p-3 text-xs text-rose-600 dark:bg-rose-950/30">
                            {Object.values(form.errors).join(' • ')}
                        </div>
                    )}

                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setShowModal(false)} className="rounded-lg border px-4 py-2 text-sm">
                            {ar ? 'إلغاء' : 'Cancel'}
                        </button>
                        <button type="submit" disabled={form.processing} className="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-medium text-white hover:bg-emerald-500">
                            {editingId !== null ? (ar ? 'حفظ التعديلات' : 'Update Plan') : ar ? 'إنشاء الباقة' : 'Create Plan'}
                        </button>
                    </div>
                </form>
            )}

            <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                {plans.map((p) => (
                    <div key={p.id} className="flex flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div className="flex items-start justify-between gap-2">
                            <div>
                                <h3 className="text-lg font-bold">{ar ? p.name_ar || p.name : p.name}</h3>
                                <div className="text-xs text-slate-500">{p.slug} • {p.tenants_count} {ar ? 'متجر' : 'tenants'}</div>
                            </div>
                            <button
                                type="button"
                                onClick={() => toggleActive(p)}
                                className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${p.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'}`}
                            >
                                {p.is_active ? (ar ? 'نشطة' : 'Active') : (ar ? 'معطلة' : 'Inactive')}
                            </button>
                        </div>

                        <div className="mt-3 text-2xl font-bold">
                            {p.monthly_price} <span className="text-sm font-normal text-slate-500">{p.currency}/{ar ? 'شهر' : 'mo'}</span>
                        </div>
                        <div className="text-xs text-slate-500">
                            {ar ? 'سنوي:' : 'Yearly:'} {p.yearly_price} {p.currency} • {p.trial_days} {ar ? 'يوم تجربة' : 'trial days'}
                        </div>

                        <ul className="mt-4 flex-1 space-y-1.5 text-xs text-slate-600 dark:text-slate-400">
                            {(p.features ?? []).map((f: any) => (
                                <li key={f.id} className="flex justify-between border-b border-slate-100 py-1 dark:border-slate-800">
                                    <span>{FEATURE_META[f.key]?.[ar ? 'ar' : 'en']?.split(' (')[0] ?? f.key}</span>
                                    <span className="font-semibold">
                                        {f.value === '-1' ? (ar ? 'غير محدود' : '∞') : f.value === 'true' ? (ar ? 'نعم' : 'Yes') : f.value === 'false' ? (ar ? 'لا' : 'No') : f.value}
                                    </span>
                                </li>
                            ))}
                        </ul>

                        <button
                            type="button"
                            onClick={() => openEdit(p)}
                            className="mt-4 inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-slate-200 py-2 text-xs font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                        >
                            <Edit3 className="h-3.5 w-3.5" />
                            <span>{ar ? 'تعديل الباقة والحدود' : 'Edit Plan & Limits'}</span>
                        </button>
                    </div>
                ))}
            </div>
        </SuperAdminLayout>
    );
}
