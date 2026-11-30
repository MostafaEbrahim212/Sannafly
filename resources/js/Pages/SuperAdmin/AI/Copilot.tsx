import React, { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import SuperAdminLayout from '@/Layouts/SuperAdminLayout';
import AIChatWindow, { AiApprovalItem, AiConversationSummary, AiMessageItem } from '@/Components/AI/AIChatWindow';
import { Activity, Bot } from 'lucide-react';

interface Props {
    agents: Array<{ id: number; key: string; name: string; name_ar?: string }>;
    conversations: AiConversationSummary[];
    activeConversation: (AiConversationSummary & { messages: AiMessageItem[] }) | null;
    pendingApprovals: AiApprovalItem[];
}

export default function SuperAdminAiCopilot({
    agents,
    conversations: initialConversations,
    activeConversation,
    pendingApprovals: initialApprovals,
}: Props) {
    const { locale = 'en' } = usePage<{ locale?: string }>().props;
    const isAr = locale === 'ar';

    const [agentKey, setAgentKey] = useState('super_admin_copilot');
    const [conversations, setConversations] = useState(initialConversations);
    const [activeId, setActiveId] = useState<number | null>(activeConversation?.id ?? null);
    const [messages, setMessages] = useState<AiMessageItem[]>(activeConversation?.messages ?? []);
    const [approvals, setApprovals] = useState<AiApprovalItem[]>(initialApprovals);
    const [sending, setSending] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const csrf = () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';

    const sendMessage = async (text: string) => {
        setSending(true);
        setError(null);
        const optimistic: AiMessageItem = { id: Date.now(), role: 'user', content: text };
        setMessages((prev) => [...prev, optimistic]);

        try {
            const res = await fetch('/super-admin/ai/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf(),
                },
                body: JSON.stringify({ message: text, agent_key: agentKey, conversation_id: activeId }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                setError(data.error || 'Request failed.');
                return;
            }
            setActiveId(data.conversation.id);
            setConversations((prev) =>
                prev.some((c) => c.id === data.conversation.id) ? prev : [data.conversation, ...prev]
            );
            setMessages((prev) => [
                ...prev.filter((m) => m.id !== optimistic.id),
                data.user_message,
                data.assistant_message,
            ]);
            if (Array.isArray(data.approvals) && data.approvals.length > 0) {
                router.reload({ only: ['pendingApprovals'] });
            }
        } catch {
            setError(isAr ? 'تعذر الاتصال.' : 'Connection error.');
        } finally {
            setSending(false);
        }
    };

    const handleApproval = async (id: number, action: 'approve' | 'reject') => {
        const res = await fetch(`/super-admin/ai/approvals/${id}/${action}`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
        });
        const data = await res.json();
        if (res.ok && data.ok) {
            setApprovals((prev) => prev.filter((a) => a.id !== id));
        } else {
            setError(data.error || 'Action failed.');
        }
    };

    const prompts = isAr
        ? [
              'ما هي إيرادات المنصة الحالية وعدد المتاجر النشطة؟',
              'ما هي الاشتراكات التي ستنتهي قريبًا؟',
              'هل توجد مدفوعات فاشلة أو أخطاء في النظام؟',
              'افحص صحة المنصة ومزودي الذكاء الاصطناعي',
          ]
        : [
              'What is current platform revenue and active merchant count?',
              'Which subscriptions are expiring in the next 7 days?',
              'Show failed payments and recurring platform errors',
              'Check platform health and AI provider status',
          ];

    return (
        <SuperAdminLayout title={isAr ? 'مساعد مدير المنصة الذكي' : 'Super Admin AI Copilot'}>
            <Head title="Super Admin AI Copilot" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex gap-2">
                        {agents.map((a) => (
                            <button
                                key={a.key}
                                type="button"
                                onClick={() => setAgentKey(a.key)}
                                className={`inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold border ${
                                    agentKey === a.key
                                        ? 'border-teal-600 bg-teal-600 text-white'
                                        : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200'
                                }`}
                            >
                                {a.key === 'platform_monitor' ? (
                                    <Activity className="w-4 h-4" />
                                ) : (
                                    <Bot className="w-4 h-4" />
                                )}
                                <span>{isAr ? a.name_ar || a.name : a.name}</span>
                            </button>
                        ))}
                    </div>
                </div>

                <AIChatWindow
                    locale={locale}
                    conversations={conversations}
                    activeConversationId={activeId}
                    messages={messages}
                    approvals={approvals}
                    suggestedPrompts={prompts}
                    sending={sending}
                    error={error}
                    onSelectConversation={(id) => router.visit(`/super-admin/ai/copilot?conversation=${id}`)}
                    onNewConversation={() => {
                        setActiveId(null);
                        setMessages([]);
                    }}
                    onSendMessage={sendMessage}
                    onApproveAction={(id) => handleApproval(id, 'approve')}
                    onRejectAction={(id) => handleApproval(id, 'reject')}
                    title={
                        agentKey === 'platform_monitor'
                            ? isAr
                                ? 'مراقب المنصة الذكي'
                                : 'AI Platform Monitor'
                            : isAr
                              ? 'مساعد مدير المنصة الذكي'
                              : 'Super Admin AI Copilot'
                    }
                    subtitle={
                        isAr
                            ? 'تحليل الإيرادات والاشتراكات وصحة المنصة بالبيانات الحقيقية'
                            : 'Live revenue, subscription, merchant, and platform health intelligence'
                    }
                />
            </div>
        </SuperAdminLayout>
    );
}
