import React, { useState } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import AIChatWindow, { AiApprovalItem, AiConversationSummary, AiMessageItem } from '@/Components/AI/AIChatWindow';
import AIUsageIndicator from '@/Components/AI/AIUsageIndicator';
import { BookOpen, Bot, Megaphone, Settings2, Trash2 } from 'lucide-react';

interface AgentOption {
    id: number;
    key: string;
    name: string;
    name_ar?: string;
    description?: string;
    description_ar?: string;
}

interface KnowledgeItem {
    id: number;
    title: string;
    source_type: string;
    locale: string;
    status: string;
    chunks_count: number;
}

interface Props {
    agents: AgentOption[];
    conversations: AiConversationSummary[];
    activeConversation: (AiConversationSummary & { messages: AiMessageItem[] }) | null;
    pendingApprovals: AiApprovalItem[];
    knowledgeSources: KnowledgeItem[];
    usage: {
        messages_used: number;
        messages_limit: number;
        tokens_used: number;
        tokens_limit: number;
        estimated_cost: number;
    } | null;
    storefrontAi: {
        enabled: boolean;
        name: string;
        welcome_en: string;
        welcome_ar: string;
    };
}

export default function MerchantAiIndex({
    agents,
    conversations: initialConversations,
    activeConversation,
    pendingApprovals: initialApprovals,
    knowledgeSources,
    usage: initialUsage,
    storefrontAi,
}: Props) {
    const { locale = 'en' } = usePage<{ locale?: string }>().props;
    const isAr = locale === 'ar';

    const [tab, setTab] = useState<'chat' | 'knowledge' | 'storefront'>('chat');
    const [agentKey, setAgentKey] = useState<string>('merchant_assistant');
    const [conversations, setConversations] = useState<AiConversationSummary[]>(initialConversations);
    const [activeId, setActiveId] = useState<number | null>(activeConversation?.id ?? null);
    const [messages, setMessages] = useState<AiMessageItem[]>(activeConversation?.messages ?? []);
    const [approvals, setApprovals] = useState<AiApprovalItem[]>(initialApprovals);
    const [usage, setUsage] = useState(initialUsage);
    const [sending, setSending] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const storefrontForm = useForm({
        enabled: storefrontAi.enabled,
        name: storefrontAi.name,
        welcome_en: storefrontAi.welcome_en,
        welcome_ar: storefrontAi.welcome_ar,
    });

    const kbForm = useForm({
        title: '',
        source_type: 'faq',
        locale: locale === 'ar' ? 'ar' : 'en',
        content: '',
    });

    const csrf = () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';

    const selectConversation = async (id: number) => {
        setActiveId(id);
        setError(null);
        const res = await fetch(`/admin/ai/conversations/${id}`, { headers: { Accept: 'application/json' } });
        if (res.ok) {
            const data = await res.json();
            setMessages(data.conversation?.messages ?? []);
        }
    };

    const deleteConversation = async (id: number) => {
        await fetch(`/admin/ai/conversations/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
        });
        setConversations((prev) => prev.filter((c) => c.id !== id));
        if (activeId === id) {
            setActiveId(null);
            setMessages([]);
        }
    };

    const sendMessage = async (text: string) => {
        setSending(true);
        setError(null);
        const optimisticUser: AiMessageItem = { id: Date.now(), role: 'user', content: text };
        setMessages((prev) => [...prev, optimisticUser]);

        try {
            const res = await fetch('/admin/ai/stream', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'text/event-stream, application/json',
                    'X-CSRF-TOKEN': csrf(),
                },
                body: JSON.stringify({
                    message: text,
                    agent_key: agentKey,
                    conversation_id: activeId,
                }),
            });

            const contentType = res.headers.get('content-type') || '';
            if (contentType.includes('text/event-stream') && res.body) {
                const streamMsgId = Date.now() + 1;
                let streamedText = '';
                setMessages((prev) => [...prev, { id: streamMsgId, role: 'assistant', content: '' }]);

                const reader = res.body.getReader();
                const decoder = new TextDecoder();
                let buffer = '';

                while (true) {
                    const { value, done } = await reader.read();
                    if (done) break;
                    buffer += decoder.decode(value, { stream: true });
                    const parts = buffer.split('\n\n');
                    buffer = parts.pop() || '';

                    for (const block of parts) {
                        const eventMatch = block.match(/^event:\s*(.+)$/m);
                        const dataMatch = block.match(/^data:\s*(.+)$/m);
                        if (!dataMatch) continue;
                        const eventName = eventMatch?.[1]?.trim() || 'message';
                        const payload = JSON.parse(dataMatch[1]);

                        if (eventName === 'delta') {
                            streamedText += payload.text || '';
                            setMessages((prev) =>
                                prev.map((m) => (m.id === streamMsgId ? { ...m, content: streamedText } : m))
                            );
                        } else if (eventName === 'done') {
                            setActiveId(payload.conversation.id);
                            setConversations((prev) =>
                                prev.some((c) => c.id === payload.conversation.id)
                                    ? prev
                                    : [payload.conversation, ...prev]
                            );
                            setMessages((prev) => [
                                ...prev.filter((m) => m.id !== optimisticUser.id && m.id !== streamMsgId),
                                payload.user_message,
                                payload.assistant_message,
                            ]);
                            if (payload.usage) setUsage(payload.usage);
                            if (Array.isArray(payload.approvals) && payload.approvals.length > 0) {
                                router.reload({ only: ['pendingApprovals'] });
                            }
                        } else if (eventName === 'error') {
                            setError(payload.error || (isAr ? 'حدث خطأ أثناء المعالجة.' : 'Failed to process message.'));
                            setMessages((prev) => prev.filter((m) => m.id !== streamMsgId));
                        }
                    }
                }
                return;
            }

            const data = await res.json();
            if (!res.ok || !data.ok) {
                setError(data.error || (isAr ? 'حدث خطأ أثناء المعالجة.' : 'Failed to process message.'));
                return;
            }
            setActiveId(data.conversation.id);
            setConversations((prev) => {
                const exists = prev.some((c) => c.id === data.conversation.id);
                return exists ? prev : [data.conversation, ...prev];
            });
            setMessages((prev) => [
                ...prev.filter((m) => m.id !== optimisticUser.id),
                data.user_message,
                data.assistant_message,
            ]);
            if (data.usage) setUsage(data.usage);
            if (Array.isArray(data.approvals) && data.approvals.length > 0) {
                router.reload({ only: ['pendingApprovals'] });
            }
        } catch {
            setError(isAr ? 'خطأ في الاتصال بالخادم.' : 'Network error.');
        } finally {
            setSending(false);
        }
    };

    const handleApproval = async (approvalId: number, action: 'approve' | 'reject') => {
        const res = await fetch(`/admin/ai/approvals/${approvalId}/${action}`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
        });
        const data = await res.json();
        if (res.ok && data.ok) {
            setApprovals((prev) => prev.filter((a) => a.id !== approvalId));
        } else {
            setError(data.error || 'Approval action failed.');
        }
    };

    const quickPrompts = isAr
        ? [
              'حلل مبيعاتي خلال آخر 30 يوم',
              'ما هي المنتجات التي قاربت على النفاد؟',
              'لخص حالة الطلبات الحالية',
              'اكتب وصف تسويقي احترافي بالعربية والإنجليزية',
          ]
        : [
              'Analyze my sales for the last 30 days',
              'Which products are running low on stock?',
              'Summarize current order statuses',
              'Generate bilingual marketing copy for a featured product',
          ];

    return (
        <AdminLayout title={isAr ? 'مساعد الذكاء الاصطناعي' : 'Merchant AI Assistant'}>
            <Head title={isAr ? 'مساعد الذكاء الاصطناعي' : 'AI Assistant'} />

            <div className="space-y-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex flex-wrap gap-2">
                        <button
                            type="button"
                            onClick={() => setTab('chat')}
                            className={`inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold ${
                                tab === 'chat'
                                    ? 'bg-teal-600 text-white'
                                    : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200'
                            }`}
                        >
                            <Bot className="w-4 h-4" />
                            <span>{isAr ? 'مساحة العمل الذكية' : 'AI Workspace'}</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => setTab('knowledge')}
                            className={`inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold ${
                                tab === 'knowledge'
                                    ? 'bg-teal-600 text-white'
                                    : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200'
                            }`}
                        >
                            <BookOpen className="w-4 h-4" />
                            <span>{isAr ? 'قاعدة معرفة المتجر' : 'Store Knowledge Base'}</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => setTab('storefront')}
                            className={`inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold ${
                                tab === 'storefront'
                                    ? 'bg-teal-600 text-white'
                                    : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200'
                            }`}
                        >
                            <Settings2 className="w-4 h-4" />
                            <span>{isAr ? 'مساعد المتجر للعملاء' : 'Storefront AI'}</span>
                        </button>
                    </div>

                    {tab === 'chat' && (
                        <div className="flex items-center gap-2">
                            {agents.map((a) => (
                                <button
                                    key={a.key}
                                    type="button"
                                    onClick={() => setAgentKey(a.key)}
                                    className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border ${
                                        agentKey === a.key
                                            ? 'border-teal-600 bg-teal-50 dark:bg-teal-900/30 text-teal-800 dark:text-teal-200'
                                            : 'border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300'
                                    }`}
                                >
                                    {a.key === 'marketing_assistant' ? (
                                        <Megaphone className="w-3.5 h-3.5" />
                                    ) : (
                                        <Bot className="w-3.5 h-3.5" />
                                    )}
                                    <span>{isAr ? a.name_ar || a.name : a.name}</span>
                                </button>
                            ))}
                        </div>
                    )}
                </div>

                <AIUsageIndicator locale={locale} usage={usage} />

                {tab === 'chat' && (
                    <AIChatWindow
                        locale={locale}
                        conversations={conversations}
                        activeConversationId={activeId}
                        messages={messages}
                        approvals={approvals}
                        suggestedPrompts={quickPrompts}
                        sending={sending}
                        error={error}
                        onSelectConversation={selectConversation}
                        onNewConversation={() => {
                            setActiveId(null);
                            setMessages([]);
                            setError(null);
                        }}
                        onDeleteConversation={deleteConversation}
                        onSendMessage={sendMessage}
                        onApproveAction={(id) => handleApproval(id, 'approve')}
                        onRejectAction={(id) => handleApproval(id, 'reject')}
                        title={
                            agentKey === 'marketing_assistant'
                                ? isAr
                                    ? 'مساعد التسويق الذكي'
                                    : 'AI Marketing Assistant'
                                : isAr
                                  ? 'مساعد التاجر الذكي'
                                  : 'Merchant AI Assistant'
                        }
                        subtitle={
                            isAr
                                ? 'متصل ببيانات متجرك الفعلية مع حماية الصلاحيات والتأكيد البشري'
                                : 'Connected to your live store data with permission & approval safeguards'
                        }
                    />
                )}

                {tab === 'knowledge' && (
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                kbForm.post('/admin/ai/knowledge', { onSuccess: () => kbForm.reset() });
                            }}
                            className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4"
                        >
                            <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                {isAr ? 'إضافة مقال أو سياسة لقاعدة المعرفة' : 'Add Store Knowledge Source'}
                            </h3>
                            <input
                                type="text"
                                value={kbForm.data.title}
                                onChange={(e) => kbForm.setData('title', e.target.value)}
                                placeholder={isAr ? 'العنوان' : 'Title'}
                                className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                                required
                            />
                            <div className="grid grid-cols-2 gap-3">
                                <select
                                    value={kbForm.data.source_type}
                                    onChange={(e) => kbForm.setData('source_type', e.target.value)}
                                    className="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                                >
                                    <option value="faq">FAQ</option>
                                    <option value="policy">Policy</option>
                                    <option value="guide">Guide</option>
                                    <option value="document">Document</option>
                                </select>
                                <select
                                    value={kbForm.data.locale}
                                    onChange={(e) => kbForm.setData('locale', e.target.value)}
                                    className="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                                >
                                    <option value="en">English</option>
                                    <option value="ar">العربية</option>
                                </select>
                            </div>
                            <textarea
                                rows={5}
                                value={kbForm.data.content}
                                onChange={(e) => kbForm.setData('content', e.target.value)}
                                placeholder={isAr ? 'اكتب المحتوى هنا...' : 'Paste policy or FAQ content...'}
                                className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                                required
                            />
                            <button
                                type="submit"
                                disabled={kbForm.processing}
                                className="px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold"
                            >
                                {isAr ? 'حفظ وفهرسة' : 'Save & Index'}
                            </button>
                        </form>

                        <div className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-3">
                            <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                {isAr ? 'المصادر المفهرسة' : 'Indexed Sources'}
                            </h3>
                            {knowledgeSources.length === 0 ? (
                                <p className="text-xs text-slate-400">
                                    {isAr ? 'لا توجد مصادر معرفة مضافة بعد.' : 'No store knowledge sources yet.'}
                                </p>
                            ) : (
                                knowledgeSources.map((src) => (
                                    <div
                                        key={src.id}
                                        className="flex items-center justify-between p-3 rounded-xl border border-slate-100 dark:border-slate-800 text-xs"
                                    >
                                        <div>
                                            <p className="font-semibold text-slate-900 dark:text-white">{src.title}</p>
                                            <p className="text-slate-500">
                                                {src.source_type} · {src.locale} · {src.chunks_count}{' '}
                                                {isAr ? 'مقطع' : 'chunks'}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => router.delete(`/admin/ai/knowledge/${src.id}`)}
                                            className="text-rose-600 hover:text-rose-700 p-1"
                                        >
                                            <Trash2 className="w-4 h-4" />
                                        </button>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                )}

                {tab === 'storefront' && (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            storefrontForm.post('/admin/ai/storefront-settings');
                        }}
                        className="max-w-2xl rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 space-y-4"
                    >
                        <h3 className="text-base font-bold text-slate-900 dark:text-white">
                            {isAr ? 'إعدادات مساعد التسوق في واجهة المتجر' : 'Storefront Customer Shopping Assistant'}
                        </h3>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={storefrontForm.data.enabled}
                                onChange={(e) => storefrontForm.setData('enabled', e.target.checked)}
                            />
                            <span>{isAr ? 'تفعيل مساعد التسوق الذكي للعملاء' : 'Enable Customer Shopping Assistant'}</span>
                        </label>
                        <div>
                            <label className="block text-xs font-semibold mb-1">
                                {isAr ? 'اسم المساعد' : 'Assistant Name'}
                            </label>
                            <input
                                type="text"
                                value={storefrontForm.data.name}
                                onChange={(e) => storefrontForm.setData('name', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold mb-1">
                                {isAr ? 'رسالة الترحيب (إنجليزي)' : 'Welcome Message (EN)'}
                            </label>
                            <input
                                type="text"
                                value={storefrontForm.data.welcome_en}
                                onChange={(e) => storefrontForm.setData('welcome_en', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold mb-1">
                                {isAr ? 'رسالة الترحيب (عربي)' : 'Welcome Message (AR)'}
                            </label>
                            <input
                                type="text"
                                value={storefrontForm.data.welcome_ar}
                                onChange={(e) => storefrontForm.setData('welcome_ar', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm"
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={storefrontForm.processing}
                            className="px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold"
                        >
                            {isAr ? 'حفظ الإعدادات' : 'Save Settings'}
                        </button>
                    </form>
                )}
            </div>
        </AdminLayout>
    );
}
