import React, { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowRight, Check, Globe, Layers, ShieldCheck, Sparkles, Store, Users, X, Zap } from 'lucide-react';
import ThemeToggle from '@/Components/ThemeToggle';
import { useColorMode } from '@/lib/colorMode';
import { useTranslation } from '@/lib/i18n';

interface LandingConfig {
    platform_name?: string;
    hero_badge_ar?: string;
    hero_badge_en?: string;
    hero_title_ar?: string;
    hero_title_en?: string;
    hero_subtitle_ar?: string;
    hero_subtitle_en?: string;
    cta_primary_ar?: string;
    cta_primary_en?: string;
    accent_color?: string;
    show_features?: boolean;
    footer_text_ar?: string;
    footer_text_en?: string;
}

interface Props {
    plans: any[];
    platformDomain: string;
    trialDays: number;
    landing?: LandingConfig;
}

const FEATURE_LABELS: Record<string, { ar: string; en: string }> = {
    max_products: { ar: 'المنتجات المسموح بها', en: 'Products Limit' },
    max_orders_per_month: { ar: 'الطلبات الشهرية', en: 'Monthly Orders' },
    max_staff: { ar: 'حسابات فريق العمل', en: 'Staff Accounts' },
    max_custom_domains: { ar: 'النطاقات الخاصة', en: 'Custom Domains' },
    custom_domains: { ar: 'ربط دومين خاص', en: 'Custom Domain Support' },
    analytics: { ar: 'تحليلات المبيعات المتقدمة', en: 'Advanced Analytics' },
};

export default function Pricing({ plans, trialDays, landing = {} }: Props) {
    const { locale, dir } = useTranslation();
    const { mode, isDark, setMode } = useColorMode();
    const ar = locale === 'ar';
    const [billing, setBilling] = useState<'monthly' | 'yearly'>('monthly');

    useEffect(() => {
        document.documentElement.dir = dir;
        document.documentElement.lang = locale;
    }, [dir, locale]);

    const accent = landing.accent_color || '#10b981';
    const brandName = landing.platform_name || 'Sannafly Cloud';
    const badge = ar
        ? landing.hero_badge_ar || 'منصة التجارة الإلكترونية السحابية المتكاملة'
        : landing.hero_badge_en || 'All-in-One Cloud E-Commerce Platform';
    const heroTitle = ar
        ? landing.hero_title_ar || 'أطلق متجرك الإلكتروني المستقل في دقائق'
        : landing.hero_title_en || 'Launch Your Independent Online Store in Minutes';
    const heroSubtitle = ar
        ? landing.hero_subtitle_ar || `تجربة مجانية لمدة ${trialDays} يوماً بدون بطاقة ائتمان، مع عزل كامل للبيانات ولوحة تحكم متكاملة.`
        : landing.hero_subtitle_en || `${trialDays}-day free trial with complete store isolation, custom branding, and full order management.`;
    const ctaText = ar
        ? landing.cta_primary_ar || 'ابدأ تجربتك المجانية'
        : landing.cta_primary_en || 'Start Free Trial';

    const formatFeature = (f: { key: string; value: string }) => {
        const label = FEATURE_LABELS[f.key]?.[ar ? 'ar' : 'en'] ?? f.key;
        if (f.value === 'true' || f.value === '1') {
            return { label, value: null, enabled: true };
        }
        if (f.value === 'false' || f.value === '0') {
            return { label, value: null, enabled: false };
        }
        if (f.value === '-1') {
            return { label, value: ar ? 'غير محدود' : 'Unlimited', enabled: true };
        }
        return { label, value: f.value, enabled: true };
    };

    const highlights = [
        {
            icon: Store,
            title: ar ? 'متجر مستقل بهويتك' : 'Your Own Branded Store',
            desc: ar ? 'ألوانك وشعارك وقوالب جاهزة مع دعم كامل للعربية والإنجليزية.' : 'Custom colors, logo, and ready themes with full RTL/LTR support.',
        },
        {
            icon: ShieldCheck,
            title: ar ? 'عزل كامل للبيانات' : 'Complete Data Isolation',
            desc: ar ? 'منتجاتك وطلباتك وعملاؤك معزولون تماماً عن أي متجر آخر.' : 'Your catalog, orders, and customers are strictly isolated per tenant.',
        },
        {
            icon: Globe,
            title: ar ? 'دومين فرعي أو خاص' : 'Subdomain or Custom Domain',
            desc: ar ? 'احصل على رابط فوري أو اربط نطاقك الخاص مع تحقق DNS.' : 'Launch instantly on a subdomain or connect your own domain with DNS.',
        },
        {
            icon: Users,
            title: ar ? 'فريق عمل وصلاحيات' : 'Staff & Role Permissions',
            desc: ar ? 'ادعُ فريقك وحدد صلاحيات كل موظف بدقة.' : 'Invite team members with granular role-based permissions.',
        },
    ];

    return (
        <div dir={dir} className="min-h-screen bg-gradient-to-b from-slate-950 via-slate-900 to-slate-950 text-slate-100">
            <Head title={`${brandName} — ${ar ? 'الباقات والأسعار' : 'Pricing & Plans'}`} />

            {/* Top Navbar */}
            <header className="sticky top-0 z-30 border-b border-white/10 bg-slate-950/80 backdrop-blur-md">
                <div className="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
                    <Link href="/" className="flex items-center gap-2.5 text-lg font-bold tracking-tight">
                        <span className="flex h-9 w-9 items-center justify-center rounded-xl text-white shadow-lg" style={{ backgroundColor: accent }}>
                            <Sparkles className="h-5 w-5" />
                        </span>
                        <span>{brandName}</span>
                    </Link>

                    <div className="flex flex-wrap items-center gap-2.5 text-sm">
                        <a
                            href={`/locale/${ar ? 'en' : 'ar'}`}
                            className="rounded-lg border border-white/15 px-3 py-1.5 text-xs font-medium text-slate-300 hover:bg-white/10"
                        >
                            {ar ? 'English' : 'العربية'}
                        </a>
                        <ThemeToggle mode={mode} isDark={isDark} onChange={setMode} locale={locale} variant="compact" />
                        <Link href="/admin/login" className="rounded-lg px-3 py-2 text-slate-300 hover:text-white">
                            {ar ? 'دخول التجار' : 'Merchant Login'}
                        </Link>
                        <Link href="/super-admin/login" className="rounded-lg px-3 py-2 text-slate-400 hover:text-white">
                            {ar ? 'إدارة المنصة' : 'Super Admin'}
                        </Link>
                        <Link
                            href="/saas/register"
                            className="rounded-xl px-4 py-2 font-semibold text-white shadow-lg transition hover:opacity-90"
                            style={{ backgroundColor: accent }}
                        >
                            {ctaText}
                        </Link>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-6xl px-6 py-16">
                {/* Hero Section */}
                <section className="mx-auto max-w-3xl text-center">
                    <span
                        className="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-4 py-1.5 text-xs font-medium"
                        style={{ color: accent }}
                    >
                        <Zap className="h-3.5 w-3.5" />
                        {badge}
                    </span>

                    <h1 className="mt-6 bg-gradient-to-b from-white to-slate-300 bg-clip-text text-4xl font-extrabold tracking-tight text-transparent sm:text-5xl">
                        {heroTitle}
                    </h1>

                    <p className="mt-5 text-base leading-relaxed text-slate-400 sm:text-lg">
                        {heroSubtitle}
                    </p>

                    <div className="mt-8 flex flex-wrap items-center justify-center gap-4">
                        <Link
                            href="/saas/register"
                            className="inline-flex items-center gap-2 rounded-xl px-6 py-3 text-sm font-bold text-white shadow-xl transition hover:opacity-90"
                            style={{ backgroundColor: accent }}
                        >
                            <span>{ctaText}</span>
                            <ArrowRight className={`h-4 w-4 ${ar ? 'rotate-180' : ''}`} />
                        </Link>
                        <Link
                            href="/admin/login"
                            className="rounded-xl border border-white/15 bg-white/5 px-6 py-3 text-sm font-semibold text-slate-200 hover:bg-white/10"
                        >
                            {ar ? 'دخول التجار / السوبر أدمن' : 'Merchant / Admin Login'}
                        </Link>
                    </div>

                    {/* Billing Cycle Switcher */}
                    <div className="mt-10 inline-flex items-center rounded-xl border border-white/10 bg-white/5 p-1">
                        <button
                            type="button"
                            onClick={() => setBilling('monthly')}
                            className={`rounded-lg px-4 py-1.5 text-xs font-semibold transition ${
                                billing === 'monthly' ? 'bg-white text-slate-900 shadow' : 'text-slate-300'
                            }`}
                        >
                            {ar ? 'دفع شهري' : 'Monthly'}
                        </button>
                        <button
                            type="button"
                            onClick={() => setBilling('yearly')}
                            className={`rounded-lg px-4 py-1.5 text-xs font-semibold transition ${
                                billing === 'yearly' ? 'bg-white text-slate-900 shadow' : 'text-slate-300'
                            }`}
                        >
                            {ar ? 'دفع سنوي (وفر شهرين)' : 'Yearly (Save 2 Months)'}
                        </button>
                    </div>
                </section>

                {/* Pricing Grid */}
                <section className="mt-12 grid grid-cols-1 gap-6 md:grid-cols-3">
                    {plans.map((plan, idx) => {
                        const popular = idx === 1;
                        const price = billing === 'yearly' ? plan.yearly_price : plan.monthly_price;
                        return (
                            <div
                                key={plan.id}
                                className={`relative flex flex-col rounded-2xl border p-7 backdrop-blur transition ${
                                    popular
                                        ? 'border-emerald-500/60 bg-slate-900/90 shadow-2xl shadow-emerald-950/50'
                                        : 'border-white/10 bg-white/[0.03]'
                                }`}
                            >
                                {popular && (
                                    <span
                                        className="absolute -top-3 start-6 rounded-full px-3 py-0.5 text-[11px] font-bold text-white shadow"
                                        style={{ backgroundColor: accent }}
                                    >
                                        {ar ? 'الأكثر اختياراً' : 'Most Popular'}
                                    </span>
                                )}

                                <div className="flex items-center justify-between">
                                    <h2 className="text-xl font-bold text-white">{ar ? plan.name_ar || plan.name : plan.name}</h2>
                                    <Layers className="h-5 w-5 text-slate-400" />
                                </div>
                                <p className="mt-2 min-h-[40px] text-sm text-slate-400">
                                    {ar ? plan.description_ar || plan.description : plan.description}
                                </p>

                                <div className="mt-6 flex items-baseline gap-1.5 border-b border-white/10 pb-6">
                                    <span className="text-4xl font-extrabold text-white">{Number(price).toLocaleString()}</span>
                                    <span className="text-sm text-slate-400">
                                        {plan.currency} / {billing === 'yearly' ? (ar ? 'سنوياً' : 'yr') : ar ? 'شهرياً' : 'mo'}
                                    </span>
                                </div>

                                <ul className="mt-6 flex-1 space-y-3 text-sm">
                                    {(plan.features ?? []).map((raw: any) => {
                                        const item = formatFeature(raw);
                                        return (
                                            <li key={raw.id} className={`flex items-center justify-between gap-3 ${item.enabled ? 'text-slate-200' : 'text-slate-500 line-through'}`}>
                                                <span className="flex items-center gap-2">
                                                    {item.enabled ? (
                                                        <Check className="h-4 w-4 shrink-0" style={{ color: accent }} />
                                                    ) : (
                                                        <X className="h-4 w-4 shrink-0 text-slate-600" />
                                                    )}
                                                    <span>{item.label}</span>
                                                </span>
                                                {item.value !== null && (
                                                    <span className="rounded-md bg-white/10 px-2 py-0.5 text-xs font-semibold text-white">
                                                        {item.value}
                                                    </span>
                                                )}
                                            </li>
                                        );
                                    })}
                                </ul>

                                <Link
                                    href={`/saas/register?plan=${plan.slug}`}
                                    className="mt-8 block rounded-xl px-4 py-3 text-center text-sm font-bold text-white transition hover:opacity-90"
                                    style={{ backgroundColor: popular ? accent : 'rgba(255,255,255,0.1)' }}
                                >
                                    {ar ? 'ابدأ بهذه الباقة' : 'Choose Plan'}
                                </Link>
                            </div>
                        );
                    })}
                </section>

                {/* Features Grid */}
                {landing.show_features !== false && (
                    <section className="mt-20">
                        <h2 className="text-center text-2xl font-bold text-white">
                            {ar ? 'كل ما تحتاجه لإدارة وتنمية متجرك' : 'Everything You Need to Scale'}
                        </h2>
                        <div className="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {highlights.map((h) => {
                                const Icon = h.icon;
                                return (
                                    <div key={h.title} className="rounded-2xl border border-white/10 bg-white/[0.03] p-5">
                                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10" style={{ color: accent }}>
                                            <Icon className="h-5 w-5" />
                                        </div>
                                        <h3 className="mt-4 font-semibold text-white">{h.title}</h3>
                                        <p className="mt-1.5 text-xs leading-relaxed text-slate-400">{h.desc}</p>
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                )}
            </main>

            <footer className="border-t border-white/10 py-8 text-center text-xs text-slate-500">
                {ar ? landing.footer_text_ar || `جميع الحقوق محفوظة © ${brandName}` : landing.footer_text_en || `All rights reserved © ${brandName}`}
            </footer>
        </div>
    );
}
