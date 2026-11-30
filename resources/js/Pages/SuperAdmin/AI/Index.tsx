import React, { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import SuperAdminLayout from '@/Layouts/SuperAdminLayout';
import { Activity, Bot, Cpu, Play, Power, ShieldCheck, Sparkles, TestTube2, Trash2 } from 'lucide-react';

interface Provider {
    id: number;
    name: string;
    slug: string;
    driver: string;
    base_url?: string | null;
    default_model?: string | null;
    is_active: boolean;
    has_api_key: boolean;
    last_health_status?: string | null;
    last_error?: string | null;
    models?: Array<{
        id: number;
        model_id: string;
        display_name: string;
        input_cost_per_1k: string;
        output_cost_per_1k: string;
    }>;
}

interface Agent {
    id: number;
    key: string;
    name: string;
    name_ar?: string | null;
    scope: string;
    ai_provider_id?: number | null;
    model_id?: string | null;
    system_prompt: string;
    temperature: string;
    max_tokens: number;
    is_active: boolean;
    provider?: { id: number; name: string } | null;
}

interface Props {
    overview: {
        total_requests: number;
        failed_requests: number;
        total_tokens: number;
        estimated_cost: number;
        active_agents: number;
        active_providers: number;
    };
    providers: Provider[];
    agents: Agent[];
    usageByTenant: Array<{
        id: number;
        agent_key: string;
        provider_slug?: string | null;
        requests_count: number;
        failed_count: number;
        input_tokens: number;
        output_tokens: number;
        estimated_cost: string;
        tenant?: { id: number; name: string; subdomain: string } | null;
    }>;
    recentConversations: Array<{
        id: number;
        title: string;
        last_message_at?: string | null;
        agent?: { name: string } | null;
        tenant?: { name: string } | null;
    }>;
    knowledgeSources: Array<{
        id: number;
        title: string;
        source_type: string;
        locale: string;
        status: string;
        chunks_count: number;
    }>;
    automations: Array<{
        id: number;
        name: string;
        schedule_cron: string;
        is_active: boolean;
        last_run_at?: string | null;
        agent?: { name: string } | null;
    }>;
}

export default function SuperAdminAiControlCenter({
    overview,
    providers,
    agents,
    usageByTenant,
    recentConversations,
    knowledgeSources,
    automations,
}: Props) {
    const { locale = 'en' } = usePage<{ locale?: string }>().props;
    const isAr = locale === 'ar';
    const [tab, setTab] = useState<'overview' | 'providers' | 'agents' | 'usage' | 'conversations' | 'knowledge' | 'automation'>('overview');
    const [testResult, setTestResult] = useState<string | null>(null);

    const providerForm = useForm({
        name: '',
        driver: 'openai',
        base_url: '',
        api_key: '',
        default_model: 'gpt-4o-mini',
        is_active: true,
    });

    const kbForm = useForm({
        title: '',
        source_type: 'guide',
        locale: 'en',
        content: '',
    });

    const modelForm = useForm({
        provider_id: providers[0]?.id ?? 0,
        model_id: '',
        display_name: '',
        input_cost_per_1k: '0.000150',
        output_cost_per_1k: '0.000600',
    });

    const autoForm = useForm({
        ai_agent_id: agents[0]?.id ?? 1,
        name: '',
        prompt: '',
        schedule_cron: '0 9 * * *',
    });

    const testProvider = async (id: number) => {
        setTestResult(null);
        const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';
        const res = await fetch(`/super-admin/ai/providers/${id}/test`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        });
        const data = await res.json();
        setTestResult(data.message || (data.ok ? 'OK' : 'Failed'));
        router.reload({ only: ['providers'] });
    };

    const tabs = [
        { id: 'overview', label: isAr ? 'نظرة عامة' : 'Overview' },
        { id: 'providers', label: isAr ? 'المزودون' : 'Providers' },
        { id: 'agents', label: isAr ? 'الوكلاء' : 'Agents' },
        { id: 'usage', label: isAr ? 'الاستهلاك والفوترة' : 'Usage & Billing' },
        { id: 'conversations', label: isAr ? 'المحادثات' : 'Conversations' },
        { id: 'knowledge', label: isAr ? 'قاعدة المعرفة' : 'Knowledge Base' },
        { id: 'automation', label: isAr ? 'الأتمتة' : 'Automation' },
    ] as const;

    return (
        <SuperAdminLayout title={isAr ? 'مركز التحكم بالذكاء الاصطناعي' : 'AI Control Center'}>
            <Head title="AI Control Center" />

            <div className="space-y-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex flex-wrap gap-2">
                        {tabs.map((t) => (
                            <button
                                key={t.id}
                                type="button"
                                onClick={() => setTab(t.id)}
                                className={`px-3.5 py-2 rounded-xl text-xs font-semibold ${
                                    tab === t.id
                                        ? 'bg-teal-600 text-white'
                                        : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200'
                                }`}
                            >
                                {t.label}
                            </button>
                        ))}
                    </div>

                    <Link
                        href="/super-admin/ai/copilot"
                        className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold"
                    >
                        <Sparkles className="w-4 h-4" />
                        <span>{isAr ? 'فتح المساعد التنفيذي' : 'Open AI Copilot'}</span>
                    </Link>
                </div>

                {tab === 'overview' && (
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        {[
                            { label: isAr ? 'إجمالي الطلبات (الشهر)' : 'Total Requests (Month)', val: overview.total_requests, icon: Activity },
                            { label: isAr ? 'الوكلاء النشطون' : 'Active Agents', val: overview.active_agents, icon: Bot },
                            { label: isAr ? 'المزودون النشطون' : 'Active Providers', val: overview.active_providers, icon: Cpu },
                            { label: isAr ? 'إجمالي التوكنات' : 'Total Tokens', val: overview.total_tokens.toLocaleString(), icon: Sparkles },
                            { label: isAr ? 'التكلفة التقديرية ($)' : 'Estimated Cost ($)', val: `$${overview.estimated_cost}`, icon: ShieldCheck },
                            { label: isAr ? 'الطلبات الفاشلة' : 'Failed Requests', val: overview.failed_requests, icon: Activity },
                        ].map((kpi) => (
                            <div key={kpi.label} className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5">
                                <p className="text-xs text-slate-500">{kpi.label}</p>
                                <p className="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{kpi.val}</p>
                            </div>
                        ))}
                    </div>
                )}

                {tab === 'providers' && (
                    <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                providerForm.post('/super-admin/ai/providers', { onSuccess: () => providerForm.reset('name', 'api_key', 'base_url') });
                            }}
                            className="lg:col-span-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-3"
                        >
                            <h3 className="text-sm font-bold">{isAr ? 'إضافة مزود ذكاء اصطناعي' : 'Add AI Provider'}</h3>
                            <input
                                type="text"
                                value={providerForm.data.name}
                                onChange={(e) => providerForm.setData('name', e.target.value)}
                                placeholder={isAr ? 'اسم المزود' : 'Provider Name'}
                                className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                                required
                            />
                            <select
                                value={providerForm.data.driver}
                                onChange={(e) => providerForm.setData('driver', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                            >
                                <option value="openai">OpenAI</option>
                                <option value="gemini">Google Gemini</option>
                                <option value="anthropic">Anthropic Claude</option>
                                <option value="openai_compatible">Ollama / OpenAI-Compatible</option>
                            </select>
                            <input
                                type="text"
                                value={providerForm.data.default_model}
                                onChange={(e) => providerForm.setData('default_model', e.target.value)}
                                placeholder="Default Model (e.g. gpt-4o-mini)"
                                className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                            />
                            <input
                                type="url"
                                value={providerForm.data.base_url}
                                onChange={(e) => providerForm.setData('base_url', e.target.value)}
                                placeholder="Custom Base URL (optional)"
                                className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                            />
                            <input
                                type="password"
                                value={providerForm.data.api_key}
                                onChange={(e) => providerForm.setData('api_key', e.target.value)}
                                placeholder="API Key (encrypted at rest)"
                                className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                            />
                            <button type="submit" disabled={providerForm.processing} className="w-full py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold">
                                {isAr ? 'حفظ المزود' : 'Save Provider'}
                            </button>
                            {testResult && <p className="text-xs text-teal-600 dark:text-teal-400">{testResult}</p>}
                        </form>

                        <div className="lg:col-span-8 space-y-3">
                            {providers.map((p) => (
                                <div key={p.id} className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 space-y-3">
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <p className="text-sm font-bold text-slate-900 dark:text-white">
                                                {p.name} <span className="text-xs font-normal text-slate-400">({p.driver})</span>
                                            </p>
                                            <p className="text-xs text-slate-500">
                                                Model: {p.default_model || 'default'} · Key: {p.has_api_key ? 'Configured' : 'Missing'} · Health: {p.last_health_status || 'untested'}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <button type="button" onClick={() => testProvider(p.id)} className="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold">
                                                <TestTube2 className="w-3.5 h-3.5" />
                                                <span>{isAr ? 'اختبار' : 'Test'}</span>
                                            </button>
                                            <button type="button" onClick={() => router.patch(`/super-admin/ai/providers/${p.id}/toggle`)} className={`inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-semibold ${p.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'}`}>
                                                <Power className="w-3.5 h-3.5" />
                                                <span>{p.is_active ? (isAr ? 'نشط' : 'Active') : isAr ? 'معطل' : 'Disabled'}</span>
                                            </button>
                                        </div>
                                    </div>
                                    {p.models && p.models.length > 0 && (
                                        <div className="pt-2 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-2">
                                            {p.models.map((m) => (
                                                <span key={m.id} className="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px]">
                                                    <span className="font-mono font-semibold">{m.model_id}</span>
                                                    <span className="text-slate-500">(${m.input_cost_per_1k}/{m.output_cost_per_1k} per 1k)</span>
                                                    <button type="button" onClick={() => router.delete(`/super-admin/ai/models/${m.id}`)} className="text-rose-500 hover:text-rose-700">×</button>
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            ))}

                            {providers.length > 0 && (
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        const pid = modelForm.data.provider_id || providers[0].id;
                                        modelForm.post(`/super-admin/ai/providers/${pid}/models`, {
                                            onSuccess: () => modelForm.reset('model_id', 'display_name'),
                                        });
                                    }}
                                    className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 grid grid-cols-1 sm:grid-cols-5 gap-2 items-end"
                                >
                                    <select value={modelForm.data.provider_id || providers[0].id} onChange={(e) => modelForm.setData('provider_id', Number(e.target.value))} className="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-2 text-xs">
                                        {providers.map((p) => (
                                            <option key={p.id} value={p.id}>{p.name}</option>
                                        ))}
                                    </select>
                                    <input type="text" value={modelForm.data.model_id} onChange={(e) => modelForm.setData('model_id', e.target.value)} placeholder="Model ID (e.g. gpt-4o)" className="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-2 text-xs" required />
                                    <input type="text" value={modelForm.data.display_name} onChange={(e) => modelForm.setData('display_name', e.target.value)} placeholder="Display Name" className="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-2 text-xs" required />
                                    <input type="number" step="0.000001" value={modelForm.data.input_cost_per_1k} onChange={(e) => modelForm.setData('input_cost_per_1k', e.target.value)} placeholder="In $/1k" className="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-2 text-xs" required />
                                    <button type="submit" className="py-2 px-3 rounded-xl bg-indigo-600 text-white text-xs font-semibold">
                                        {isAr ? 'حفظ تسعير الموديل' : 'Save Model Price'}
                                    </button>
                                </form>
                            )}
                        </div>
                    </div>
                )}

                {tab === 'agents' && (
                    <div className="space-y-3">
                        {agents.map((a) => (
                            <div key={a.id} className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 flex flex-wrap items-center justify-between gap-4">
                                <div>
                                    <p className="text-sm font-bold">{isAr ? a.name_ar || a.name : a.name}</p>
                                    <p className="text-xs text-slate-500">
                                        Key: {a.key} · Scope: {a.scope} · Provider: {a.provider?.name || 'Auto'} · Max Tokens: {a.max_tokens}
                                    </p>
                                </div>
                                <div className="flex items-center gap-2">
                                    <select
                                        value={a.ai_provider_id ?? ''}
                                        onChange={(e) =>
                                            router.patch(`/super-admin/ai/agents/${a.id}`, {
                                                ai_provider_id: e.target.value ? Number(e.target.value) : null,
                                                system_prompt: a.system_prompt,
                                                temperature: Number(a.temperature),
                                                max_tokens: a.max_tokens,
                                                is_active: a.is_active,
                                            })
                                        }
                                        className="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs"
                                    >
                                        <option value="">Auto Active Provider</option>
                                        {providers.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.name}
                                            </option>
                                        ))}
                                    </select>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.patch(`/super-admin/ai/agents/${a.id}`, {
                                                ai_provider_id: a.ai_provider_id,
                                                system_prompt: a.system_prompt,
                                                temperature: Number(a.temperature),
                                                max_tokens: a.max_tokens,
                                                is_active: !a.is_active,
                                            })
                                        }
                                        className={`px-3 py-1.5 rounded-xl text-xs font-semibold ${a.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'}`}
                                    >
                                        {a.is_active ? (isAr ? 'مفعل' : 'Enabled') : isAr ? 'معطل' : 'Disabled'}
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {tab === 'usage' && (
                    <div className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                        <table className="w-full text-xs">
                            <thead className="bg-slate-50 dark:bg-slate-800/60 text-slate-500">
                                <tr>
                                    <th className="p-3 text-start">{isAr ? 'المتجر' : 'Tenant'}</th>
                                    <th className="p-3 text-start">{isAr ? 'الوكيل' : 'Agent'}</th>
                                    <th className="p-3 text-start">{isAr ? 'الطلبات' : 'Requests'}</th>
                                    <th className="p-3 text-start">{isAr ? 'التوكنات' : 'Tokens'}</th>
                                    <th className="p-3 text-start">{isAr ? 'التكلفة' : 'Cost'}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                {usageByTenant.map((row) => (
                                    <tr key={row.id}>
                                        <td className="p-3 font-semibold">{row.tenant?.name || 'Platform'}</td>
                                        <td className="p-3">{row.agent_key}</td>
                                        <td className="p-3">{row.requests_count} ({row.failed_count} failed)</td>
                                        <td className="p-3">{(row.input_tokens + row.output_tokens).toLocaleString()}</td>
                                        <td className="p-3">${Number(row.estimated_cost).toFixed(4)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {tab === 'conversations' && (
                    <div className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 divide-y divide-slate-100 dark:divide-slate-800">
                        {recentConversations.map((c) => (
                            <div key={c.id} className="p-4 flex items-center justify-between text-xs">
                                <div>
                                    <p className="font-bold">{c.title}</p>
                                    <p className="text-slate-500">{c.agent?.name} · {c.tenant?.name || 'Platform'}</p>
                                </div>
                                <span className="text-slate-400">{c.last_message_at || ''}</span>
                            </div>
                        ))}
                    </div>
                )}

                {tab === 'knowledge' && (
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                kbForm.post('/super-admin/ai/knowledge', { onSuccess: () => kbForm.reset() });
                            }}
                            className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-3"
                        >
                            <h3 className="text-sm font-bold">{isAr ? 'إضافة وثائق المنصة' : 'Add Platform Knowledge Source'}</h3>
                            <input type="text" value={kbForm.data.title} onChange={(e) => kbForm.setData('title', e.target.value)} placeholder="Title" className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm" required />
                            <textarea rows={4} value={kbForm.data.content} onChange={(e) => kbForm.setData('content', e.target.value)} placeholder="Documentation or FAQ content..." className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm" required />
                            <button type="submit" className="px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold">
                                {isAr ? 'حفظ وفهرسة' : 'Save & Index'}
                            </button>
                        </form>
                        <div className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-2">
                            {knowledgeSources.map((s) => (
                                <div key={s.id} className="flex items-center justify-between p-3 rounded-xl border border-slate-100 dark:border-slate-800 text-xs">
                                    <div>
                                        <p className="font-bold">{s.title}</p>
                                        <p className="text-slate-500">{s.source_type} · {s.chunks_count} chunks</p>
                                    </div>
                                    <button type="button" onClick={() => router.delete(`/super-admin/ai/knowledge/${s.id}`)} className="text-rose-600 p-1">
                                        <Trash2 className="w-4 h-4" />
                                    </button>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                {tab === 'automation' && (
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                autoForm.post('/super-admin/ai/automations', { onSuccess: () => autoForm.reset('name', 'prompt') });
                            }}
                            className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-3"
                        >
                            <h3 className="text-sm font-bold">{isAr ? 'إنشاء مهمة ذكية مجدولة' : 'Create Scheduled AI Automation'}</h3>
                            <select value={autoForm.data.ai_agent_id} onChange={(e) => autoForm.setData('ai_agent_id', Number(e.target.value))} className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm">
                                {agents.map((a) => (
                                    <option key={a.id} value={a.id}>{a.name}</option>
                                ))}
                            </select>
                            <input type="text" value={autoForm.data.name} onChange={(e) => autoForm.setData('name', e.target.value)} placeholder="Automation Name" className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm" required />
                            <input type="text" value={autoForm.data.schedule_cron} onChange={(e) => autoForm.setData('schedule_cron', e.target.value)} placeholder="Cron (e.g. 0 9 * * *)" className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm" required />
                            <textarea rows={3} value={autoForm.data.prompt} onChange={(e) => autoForm.setData('prompt', e.target.value)} placeholder="Prompt to run..." className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm" required />
                            <button type="submit" className="px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold">
                                {isAr ? 'إنشاء الأتمتة' : 'Create Automation'}
                            </button>
                        </form>
                        <div className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-3">
                            {automations.map((auto) => (
                                <div key={auto.id} className="flex items-center justify-between p-3 rounded-xl border border-slate-100 dark:border-slate-800 text-xs">
                                    <div>
                                        <p className="font-bold">{auto.name}</p>
                                        <p className="text-slate-500">{auto.agent?.name} · {auto.schedule_cron}</p>
                                    </div>
                                    <button type="button" onClick={() => router.post(`/super-admin/ai/automations/${auto.id}/run`)} className="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-teal-600 text-white font-semibold">
                                        <Play className="w-3.5 h-3.5" />
                                        <span>{isAr ? 'تشغيل الآن' : 'Run Now'}</span>
                                    </button>
                                </div>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </SuperAdminLayout>
    );
}
