import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { CheckCircle2, Circle, ExternalLink, PackagePlus, Paintbrush, Rocket, Truck } from 'lucide-react';
import AdminLayout from '@/Layouts/AdminLayout';
import { useTranslation } from '@/lib/i18n';

interface Props {
    tenant: any;
    storeUrl: string;
    checklist: {
        has_products: boolean;
        products_count: number;
        has_payment_methods: boolean;
    };
    currentSettings: {
        site_name: string;
        site_name_ar: string;
        primary_color: string;
        currency: string;
    };
}

export default function Index({ tenant, storeUrl, checklist, currentSettings }: Props) {
    const { locale } = useTranslation();
    const ar = locale === 'ar';

    const form = useForm(currentSettings);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/admin/setup');
    };

    const steps = [
        {
            done: true,
            title: ar ? 'تم إنشاء المتجر وتفعيل الفترة التجريبية' : 'Store Provisioned & Trial Activated',
            desc: storeUrl,
            href: storeUrl,
            external: true,
            icon: Rocket,
        },
        {
            done: checklist.has_products,
            title: ar ? 'أضف أول منتج لمتجرك' : 'Add Your First Product',
            desc: ar ? `لديك حالياً ${checklist.products_count} منتج` : `Currently ${checklist.products_count} products`,
            href: '/admin/products/create',
            icon: PackagePlus,
        },
        {
            done: false,
            title: ar ? 'خصص ألوان وشعار المتجر' : 'Customize Store Theme & Logo',
            desc: ar ? 'اختر الثيم المناسب لهويتك' : 'Pick colors, logo, and layout',
            href: '/admin/customizer',
            icon: Paintbrush,
        },
        {
            done: checklist.has_payment_methods,
            title: ar ? 'مراجعة الشحن وطرق الدفع' : 'Configure Shipping & Payments',
            desc: ar ? 'الدفع عند الاستلام مفعّل تلقائياً' : 'COD is enabled by default',
            href: '/admin/payment-methods',
            icon: Truck,
        },
    ];

    return (
        <AdminLayout title={ar ? 'إعداد المتجر الجديد' : 'Store Setup Wizard'}>
            <Head title={ar ? 'إعداد المتجر' : 'Store Setup'} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-emerald-700 to-teal-600 p-6 text-white shadow-lg">
                    <div>
                        <h1 className="text-2xl font-bold">
                            {ar ? `مرحباً بك في متجرك "${tenant?.name}"!` : `Welcome to "${tenant?.name}"!`}
                        </h1>
                        <p className="mt-1 text-sm text-emerald-100">
                            {ar ? 'متجرك معزول وجاهز تماماً. أكمل الخطوات التالية لإطلاقه:' : 'Your isolated store is ready. Complete these quick steps to launch:'}
                        </p>
                    </div>
                    <a
                        href={storeUrl}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-emerald-800 shadow hover:bg-emerald-50"
                    >
                        <span>{ar ? 'معاينة المتجر' : 'View Storefront'}</span>
                        <ExternalLink className="h-4 w-4" />
                    </a>
                </div>

                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    {steps.map((s) => {
                        const Icon = s.icon;
                        return (
                            <div key={s.title} className="flex items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                                <div className="flex items-start gap-3">
                                    {s.done ? (
                                        <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                                    ) : (
                                        <Circle className="mt-0.5 h-5 w-5 shrink-0 text-slate-400" />
                                    )}
                                    <div>
                                        <div className="font-semibold">{s.title}</div>
                                        <div className="mt-0.5 text-xs text-slate-500">{s.desc}</div>
                                    </div>
                                </div>
                                {s.external ? (
                                    <a href={s.href} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium hover:bg-slate-200 dark:bg-slate-800">
                                        <Icon className="h-3.5 w-3.5" />
                                        <span>{ar ? 'فتح' : 'Open'}</span>
                                    </a>
                                ) : (
                                    <Link href={s.href} className="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-500">
                                        <Icon className="h-3.5 w-3.5" />
                                        <span>{ar ? 'إعداد' : 'Setup'}</span>
                                    </Link>
                                )}
                            </div>
                        );
                    })}
                </div>

                <form onSubmit={submit} className="space-y-4 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="text-lg font-semibold">{ar ? 'الإعدادات السريعة للهوية' : 'Quick Store Identity'}</h2>
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label className="mb-1 block text-xs font-medium">{ar ? 'اسم المتجر (EN)' : 'Store Name (EN)'}</label>
                            <input value={form.data.site_name} onChange={(e) => form.setData('site_name', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium">{ar ? 'اسم المتجر (AR)' : 'Store Name (AR)'}</label>
                            <input value={form.data.site_name_ar} onChange={(e) => form.setData('site_name_ar', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium">{ar ? 'العملة' : 'Currency'}</label>
                            <input value={form.data.currency} onChange={(e) => form.setData('currency', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium">{ar ? 'اللون الأساسي' : 'Brand Color'}</label>
                            <input type="color" value={form.data.primary_color} onChange={(e) => form.setData('primary_color', e.target.value)} className="h-9 w-20 cursor-pointer rounded border" />
                        </div>
                    </div>
                    <button type="submit" disabled={form.processing} className="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-medium text-white hover:bg-emerald-500">
                        {ar ? 'حفظ الإعدادات' : 'Save Quick Setup'}
                    </button>
                </form>
            </div>
        </AdminLayout>
    );
}
