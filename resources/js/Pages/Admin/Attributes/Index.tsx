import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Edit3, Plus, Sliders, X } from 'lucide-react';
import AdminLayout from '@/Layouts/AdminLayout';
import { useTranslation } from '@/lib/i18n';

interface OptionDraft {
    value: string;
    value_ar: string;
    color_hex: string;
}

export default function AttributesIndex({ attributes }: { attributes: any[] }) {
    const { t, locale, localized } = useTranslation();
    const ar = locale === 'ar';
    const form = useForm({ name: '', name_ar: '', type: 'select' });
    const [optionInputs, setOptionInputs] = useState<Record<number, OptionDraft>>({});
    const [editingAttrId, setEditingAttrId] = useState<number | null>(null);
    const [editAttrData, setEditAttrData] = useState({ name: '', name_ar: '', type: 'select' });

    const startEditAttr = (attr: any) => {
        setEditingAttrId(attr.id);
        setEditAttrData({ name: attr.name ?? '', name_ar: attr.name_ar ?? '', type: attr.type ?? 'select' });
    };

    const saveEditAttr = (e: React.FormEvent, attrId: number) => {
        e.preventDefault();
        router.put(`/admin/attributes/${attrId}`, editAttrData, {
            onSuccess: () => setEditingAttrId(null),
        });
    };

    const submitAttr = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/admin/attributes', { onSuccess: () => form.reset() });
    };

    const updateDraft = (attrId: number, patch: Partial<OptionDraft>) => {
        setOptionInputs((prev) => ({
            ...prev,
            [attrId]: {
                value: prev[attrId]?.value ?? '',
                value_ar: prev[attrId]?.value_ar ?? '',
                color_hex: prev[attrId]?.color_hex ?? '#0f766e',
                ...patch,
            },
        }));
    };

    const addOption = (attrId: number, type: string) => {
        const draft = optionInputs[attrId];
        const value = (draft?.value || '').trim();
        if (!value) return;

        router.post(
            `/admin/attributes/${attrId}/options`,
            {
                value,
                value_ar: (draft?.value_ar || '').trim() || null,
                color_hex: type === 'color' ? draft?.color_hex || null : null,
            },
            {
                onSuccess: () =>
                    setOptionInputs((prev) => ({
                        ...prev,
                        [attrId]: { value: '', value_ar: '', color_hex: '#0f766e' },
                    })),
            }
        );
    };

    return (
        <AdminLayout title={t('attributes')}>
            <Head title={t('attributes')} />
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <form
                    onSubmit={submitAttr}
                    className="h-fit space-y-3.5 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-4 dark:border-slate-800 dark:bg-slate-900"
                >
                    <h2 className="flex items-center gap-2 text-sm font-bold">
                        <Plus className="h-4 w-4 text-teal-600" />
                        <span>{t('new_attribute')}</span>
                    </h2>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                            {ar ? 'اسم الخاصية (إنجليزي)' : 'Attribute Name (EN)'}
                        </label>
                        <input
                            type="text"
                            placeholder={ar ? 'مثال: Color, Size' : t('attribute_name_placeholder')}
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            className="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                            required
                        />
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                            {ar ? 'اسم الخاصية (عربي)' : 'Attribute Name (AR)'}
                        </label>
                        <input
                            type="text"
                            placeholder={ar ? 'مثال: اللون، المقاس' : 'e.g. اللون، المقاس'}
                            value={form.data.name_ar}
                            onChange={(e) => form.setData('name_ar', e.target.value)}
                            className="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                        />
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">
                            {ar ? 'نوع الخاصية' : 'Type'}
                        </label>
                        <select
                            value={form.data.type}
                            onChange={(e) => form.setData('type', e.target.value)}
                            className="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
                        >
                            <option value="select">{t('attr_select')}</option>
                            <option value="color">{t('attr_color')}</option>
                            <option value="text">{t('attr_text')}</option>
                        </select>
                    </div>

                    <button
                        type="submit"
                        disabled={form.processing}
                        className="w-full rounded-xl bg-teal-700 py-2.5 text-xs font-semibold text-white hover:bg-teal-800"
                    >
                        {t('create')}
                    </button>
                </form>

                <div className="space-y-4 lg:col-span-8">
                    {attributes.map((attr) => {
                        const draft = optionInputs[attr.id] || { value: '', value_ar: '', color_hex: '#0f766e' };
                        return (
                            <div
                                key={attr.id}
                                className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
                            >
                                <div className="mb-3 flex items-center justify-between gap-2">
                                    <div className="flex items-center gap-2 text-sm font-bold">
                                        <Sliders className="h-4 w-4 text-teal-600" />
                                        <span>{localized(attr.name, attr.name_ar)}</span>
                                        {attr.name_ar && attr.name !== attr.name_ar && (
                                            <span className="text-xs font-normal text-slate-400">
                                                ({ar ? attr.name : attr.name_ar})
                                            </span>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            onClick={() => (editingAttrId === attr.id ? setEditingAttrId(null) : startEditAttr(attr))}
                                            className="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                        >
                                            <Edit3 className="h-3 w-3" />
                                            <span>{ar ? 'تعديل' : 'Edit'}</span>
                                        </button>
                                        <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {t(`attr_${attr.type}`, attr.type)}
                                        </span>
                                    </div>
                                </div>

                                {editingAttrId === attr.id && (
                                    <form onSubmit={(e) => saveEditAttr(e, attr.id)} className="mb-4 grid grid-cols-1 gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-4 dark:border-slate-700 dark:bg-slate-950">
                                        <input
                                            type="text"
                                            placeholder={ar ? 'الاسم (إنجليزي)' : 'Name (EN)'}
                                            value={editAttrData.name}
                                            onChange={(e) => setEditAttrData((prev) => ({ ...prev, name: e.target.value }))}
                                            className="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
                                            required
                                        />
                                        <input
                                            type="text"
                                            placeholder={ar ? 'الاسم (عربي)' : 'Name (AR)'}
                                            value={editAttrData.name_ar}
                                            onChange={(e) => setEditAttrData((prev) => ({ ...prev, name_ar: e.target.value }))}
                                            className="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
                                        />
                                        <select
                                            value={editAttrData.type}
                                            onChange={(e) => setEditAttrData((prev) => ({ ...prev, type: e.target.value }))}
                                            className="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900"
                                        >
                                            <option value="select">{t('attr_select')}</option>
                                            <option value="color">{t('attr_color')}</option>
                                            <option value="text">{t('attr_text')}</option>
                                        </select>
                                        <button type="submit" className="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500">
                                            {ar ? 'حفظ' : 'Save'}
                                        </button>
                                    </form>
                                )}

                                <div className="mb-4 flex flex-wrap gap-2">
                                    {attr.options?.map((opt: any) => (
                                        <span
                                            key={opt.id}
                                            className="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-medium dark:border-slate-700 dark:bg-slate-800"
                                        >
                                            {opt.color_hex && (
                                                <span
                                                    className="h-3 w-3 rounded-full border border-black/10"
                                                    style={{ backgroundColor: opt.color_hex }}
                                                />
                                            )}
                                            <span>{localized(opt.value, opt.value_ar)}</span>
                                            {opt.value_ar && opt.value !== opt.value_ar && (
                                                <span className="text-[10px] text-slate-400">
                                                    ({ar ? opt.value : opt.value_ar})
                                                </span>
                                            )}
                                            <button
                                                type="button"
                                                onClick={() => router.delete(`/admin/attribute-options/${opt.id}`)}
                                                className="text-slate-400 hover:text-red-600"
                                            >
                                                <X className="h-3.5 w-3.5" />
                                            </button>
                                        </span>
                                    ))}
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    {attr.type === 'color' && (
                                        <input
                                            type="color"
                                            value={draft.color_hex}
                                            onChange={(e) => updateDraft(attr.id, { color_hex: e.target.value })}
                                            className="h-9 w-11 cursor-pointer rounded-xl border border-slate-300 p-0.5 dark:border-slate-700"
                                        />
                                    )}
                                    <input
                                        type="text"
                                        placeholder={ar ? 'القيمة بالإنجليزية (مثال: Red, XL)' : 'Value EN (e.g. Red, XL)'}
                                        value={draft.value}
                                        onChange={(e) => updateDraft(attr.id, { value: e.target.value })}
                                        onKeyDown={(e) => e.key === 'Enter' && (e.preventDefault(), addOption(attr.id, attr.type))}
                                        className="min-w-[150px] flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-950"
                                    />
                                    <input
                                        type="text"
                                        placeholder={ar ? 'القيمة بالعربية (مثال: أحمر، كبير)' : 'Value AR (optional)'}
                                        value={draft.value_ar}
                                        onChange={(e) => updateDraft(attr.id, { value_ar: e.target.value })}
                                        onKeyDown={(e) => e.key === 'Enter' && (e.preventDefault(), addOption(attr.id, attr.type))}
                                        className="min-w-[150px] flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-950"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => addOption(attr.id, attr.type)}
                                        className="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                                    >
                                        {t('add')}
                                    </button>
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </AdminLayout>
    );
}
