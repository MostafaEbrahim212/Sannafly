import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { Check, Sparkles } from 'lucide-react';
import { useTranslation } from '@/lib/i18n';

interface Props {
    plans: any[];
    platformDomain: string;
    trialDays: number;
}

export default function Pricing({ plans, trialDays }: Props) {
    const { locale, dir } = useTranslation();
    const ar = locale === 'ar';

    return (
        <div dir={dir} className="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <Head title={ar ? 'باقات سنافلي السحابية' : 'Sannafly SaaS Pricing'} />
            <header className="border-b border-slate-200 bg-white/80 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80">
                <div className="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
                    <Link href="/saas/pricing" className="flex items-center gap-2 text-lg font-bold">
                        <Sparkles className="h-5 w-5 text-emerald-600" />
                        <span>Sannafly Cloud</span>
                    </Link>
                    <div className="flex items-center gap-3 text-sm">
                        <Link href="/admin/login" className="text-slate-600 hover:text-slate-900 dark:text-slate-300">
                            {ar ? 'تسجيل الدخول' : 'Sign In'}
                        </Link>
                        <Link href="/saas/register" className="rounded-lg bg-emerald-600 px-4 py-2 font-medium text-white hover:bg-emerald-500">
                            {ar ? 'ابدأ متجرك مجاناً' : 'Start Free Trial'}
                        </Link>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-6xl px-6 py-14">
                <div className="mx-auto max-w-2xl text-center">
                    <h1 className="text-3xl font-extrabold tracking-tight sm:text-4xl">
                        {ar ? 'أطلق متجرك الإلكتروني المستقل في دقائق' : 'Launch Your Independent Online Store in Minutes'}
                    </h1>
                    <p className="mt-3 text-slate-600 dark:text-slate-400">
                        {ar
                            ? `تجربة مجانية لمدة ${trialDays} يوماً بدون بطاقة ائتمان، مع عزل كامل للبيانات ولوحة تحكم متكاملة.`
                            : `${trialDays}-day free trial with complete store isolation, custom branding, and full order management.`}
                    </p>
                </div>

                <div className="mt-12 grid grid-cols-1 gap-6 md:grid-cols-3">
                    {plans.map((plan) => (
                        <div key={plan.id} className="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <h2 className="text-xl font-bold">{ar ? plan.name_ar || plan.name : plan.name}</h2>
                            <p className="mt-1 text-sm text-slate-500">{ar ? plan.description_ar || plan.description : plan.description}</p>
                            <div className="mt-5 text-3xl font-extrabold">
                                {plan.monthly_price} <span className="text-sm font-normal text-slate-500">{plan.currency} / {ar ? 'شهرياً' : 'mo'}</span>
                            </div>
                            <ul className="mt-6 flex-1 space-y-2.5 text-sm">
                                {(plan.features ?? []).map((f: any) => (
                                    <li key={f.id} className="flex items-center gap-2">
                                        <Check className="h-4 w-4 text-emerald-600" />
                                        <span>{f.key}: <strong>{f.value === '-1' ? (ar ? 'غير محدود' : 'Unlimited') : f.value}</strong></span>
                                    </li>
                                ))}
                            </ul>
                            <Link
                                href={`/saas/register?plan=${plan.slug}`}
                                className="mt-6 block rounded-xl bg-emerald-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-emerald-500"
                            >
                                {ar ? 'اختر هذه الباقة' : 'Choose Plan'}
                            </Link>
                        </div>
                    ))}
                </div>
            </main>
        </div>
    );
}
