import React, { useState } from 'react';
import {
    Bot,
    Check,
    CheckCircle2,
    Copy,
    Loader2,
    Plus,
    Send,
    ShieldAlert,
    Sparkles,
    Trash2,
    User,
    Wrench,
    XCircle,
} from 'lucide-react';

export interface AiMessageItem {
    id: number;
    role: 'user' | 'assistant' | 'system' | 'tool';
    content: string;
    tool_calls?: Array<{
        tool: string;
        arguments?: Record<string, unknown>;
        result?: Record<string, unknown>;
    }> | null;
    model_id?: string | null;
    input_tokens?: number;
    output_tokens?: number;
    status?: string;
    created_at?: string;
}

export interface AiConversationSummary {
    id: number;
    ai_agent_id: number;
    title: string;
    last_message_at?: string | null;
}

export interface AiApprovalItem {
    id: number;
    tool_name: string;
    action_title: string;
    action_description?: string | null;
    arguments: Record<string, unknown>;
    status: string;
    expires_at: string;
}

interface AIChatWindowProps {
    locale: string;
    conversations: AiConversationSummary[];
    activeConversationId: number | null;
    messages: AiMessageItem[];
    approvals?: AiApprovalItem[];
    suggestedPrompts: string[];
    sending: boolean;
    error?: string | null;
    onSelectConversation: (id: number) => void;
    onNewConversation: () => void;
    onDeleteConversation?: (id: number) => void;
    onSendMessage: (message: string) => void;
    onApproveAction?: (approvalId: number) => void;
    onRejectAction?: (approvalId: number) => void;
    title: string;
    subtitle?: string;
}

export default function AIChatWindow({
    locale,
    conversations,
    activeConversationId,
    messages,
    approvals = [],
    suggestedPrompts,
    sending,
    error,
    onSelectConversation,
    onNewConversation,
    onDeleteConversation,
    onSendMessage,
    onApproveAction,
    onRejectAction,
    title,
    subtitle,
}: AIChatWindowProps) {
    const isAr = locale === 'ar';
    const [input, setInput] = useState('');
    const [copiedId, setCopiedId] = useState<number | null>(null);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        const trimmed = input.trim();
        if (!trimmed || sending) return;
        setInput('');
        onSendMessage(trimmed);
    };

    const copyText = (id: number, text: string) => {
        navigator.clipboard?.writeText(text);
        setCopiedId(id);
        setTimeout(() => setCopiedId(null), 1500);
    };

    return (
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 min-h-[620px]">
            {/* AIChatSidebar */}
            <aside className="lg:col-span-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3 flex flex-col">
                <button
                    type="button"
                    onClick={onNewConversation}
                    className="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold transition"
                >
                    <Plus className="w-4 h-4" />
                    <span>{isAr ? 'محادثة جديدة' : 'New Conversation'}</span>
                </button>

                <div className="mt-3 flex-1 space-y-1.5 overflow-y-auto max-h-[520px]">
                    {conversations.length === 0 ? (
                        <p className="text-xs text-slate-400 text-center py-6">
                            {isAr ? 'لا توجد محادثات سابقة بعد.' : 'No conversations yet.'}
                        </p>
                    ) : (
                        conversations.map((conv) => (
                            <div
                                key={conv.id}
                                className={`group flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs cursor-pointer transition ${
                                    activeConversationId === conv.id
                                        ? 'bg-teal-50 dark:bg-teal-900/30 text-teal-800 dark:text-teal-200 font-semibold'
                                        : 'hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300'
                                }`}
                                onClick={() => onSelectConversation(conv.id)}
                            >
                                <span className="truncate flex-1">{conv.title}</span>
                                {onDeleteConversation && (
                                    <button
                                        type="button"
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            onDeleteConversation(conv.id);
                                        }}
                                        className="opacity-0 group-hover:opacity-100 text-slate-400 hover:text-rose-500 p-0.5"
                                        title={isAr ? 'حذف' : 'Delete'}
                                    >
                                        <Trash2 className="w-3.5 h-3.5" />
                                    </button>
                                )}
                            </div>
                        ))
                    )}
                </div>
            </aside>

            {/* Main Chat Workspace */}
            <div className="lg:col-span-9 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex flex-col overflow-hidden">
                <div className="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div className="flex items-center gap-2.5">
                        <div className="w-9 h-9 rounded-xl bg-teal-50 dark:bg-teal-900/40 text-teal-600 dark:text-teal-300 flex items-center justify-center">
                            <Sparkles className="w-5 h-5" />
                        </div>
                        <div>
                            <h2 className="text-sm font-bold text-slate-900 dark:text-white">{title}</h2>
                            {subtitle && <p className="text-xs text-slate-500 dark:text-slate-400">{subtitle}</p>}
                        </div>
                    </div>
                </div>

                {/* Pending Approvals Banner */}
                {approvals.length > 0 && (
                    <div className="px-5 py-3 bg-amber-50 dark:bg-amber-950/30 border-b border-amber-200 dark:border-amber-800 space-y-2">
                        {approvals.map((app) => (
                            <div
                                key={app.id}
                                className="flex flex-wrap items-center justify-between gap-3 text-xs text-amber-900 dark:text-amber-200"
                            >
                                <div className="flex items-start gap-2">
                                    <ShieldAlert className="w-4 h-4 shrink-0 mt-0.5 text-amber-600" />
                                    <div>
                                        <p className="font-bold">{app.action_title}</p>
                                        <p className="text-[11px] opacity-80">
                                            {app.tool_name} — {JSON.stringify(app.arguments)}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    {onApproveAction && (
                                        <button
                                            type="button"
                                            onClick={() => onApproveAction(app.id)}
                                            className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold"
                                        >
                                            <CheckCircle2 className="w-3.5 h-3.5" />
                                            <span>{isAr ? 'تأكيد وتنفيذ' : 'Approve & Run'}</span>
                                        </button>
                                    )}
                                    {onRejectAction && (
                                        <button
                                            type="button"
                                            onClick={() => onRejectAction(app.id)}
                                            className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-200 dark:bg-slate-800 hover:bg-rose-100 text-slate-700 dark:text-slate-200 font-semibold"
                                        >
                                            <XCircle className="w-3.5 h-3.5" />
                                            <span>{isAr ? 'رفض' : 'Reject'}</span>
                                        </button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {/* Messages Feed */}
                <div className="flex-1 p-5 space-y-4 overflow-y-auto max-h-[430px]">
                    {messages.length === 0 ? (
                        <div className="py-8 text-center space-y-4">
                            <Bot className="w-10 h-10 mx-auto text-teal-600 dark:text-teal-400" />
                            <p className="text-sm text-slate-600 dark:text-slate-300">
                                {isAr
                                    ? 'ابدأ المحادثة بسؤال أو اختر أحد الاقتراحات السريعة:'
                                    : 'Start a conversation or choose a quick prompt below:'}
                            </p>
                            <div className="flex flex-wrap justify-center gap-2 max-w-2xl mx-auto">
                                {suggestedPrompts.map((prompt) => (
                                    <button
                                        key={prompt}
                                        type="button"
                                        onClick={() => onSendMessage(prompt)}
                                        disabled={sending}
                                        className="px-3 py-1.5 rounded-full border border-slate-200 dark:border-slate-700 hover:border-teal-500 text-xs text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-800/60 transition"
                                    >
                                        {prompt}
                                    </button>
                                ))}
                            </div>
                        </div>
                    ) : (
                        messages.map((msg) => (
                            <div
                                key={msg.id}
                                className={`flex gap-3 ${msg.role === 'user' ? 'justify-end' : 'justify-start'}`}
                            >
                                {msg.role !== 'user' && (
                                    <div className="w-8 h-8 rounded-xl bg-teal-100 dark:bg-teal-900/40 text-teal-700 dark:text-teal-300 flex items-center justify-center shrink-0">
                                        <Bot className="w-4 h-4" />
                                    </div>
                                )}

                                <div
                                    className={`max-w-[82%] rounded-2xl px-4 py-3 text-sm whitespace-pre-wrap ${
                                        msg.role === 'user'
                                            ? 'bg-teal-600 text-white'
                                            : msg.status === 'failed'
                                              ? 'bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200'
                                              : 'bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100'
                                    }`}
                                >
                                    <div>{msg.content}</div>

                                    {/* AIToolExecutionCard */}
                                    {msg.tool_calls && msg.tool_calls.length > 0 && (
                                        <div className="mt-2.5 pt-2 border-t border-slate-200/60 dark:border-slate-700 space-y-1.5">
                                            {msg.tool_calls.map((tc, idx) => (
                                                <div
                                                    key={`${msg.id}-tool-${idx}`}
                                                    className="text-[11px] rounded-lg bg-white/80 dark:bg-slate-900/70 px-2.5 py-1.5 flex items-center gap-1.5 text-slate-600 dark:text-slate-300"
                                                >
                                                    <Wrench className="w-3 h-3 text-teal-600 shrink-0" />
                                                    <span className="font-mono font-semibold">{tc.tool}</span>
                                                    <span className="opacity-70">
                                                        {tc.result?.requires_approval
                                                            ? isAr
                                                                ? '(بانتظار التأكيد)'
                                                                : '(awaiting approval)'
                                                            : tc.result?.ok
                                                              ? isAr
                                                                  ? '(تم التنفيذ)'
                                                                  : '(executed)'
                                                              : '(error)'}
                                                    </span>
                                                </div>
                                            ))}
                                        </div>
                                    )}

                                    {msg.role === 'assistant' && (
                                        <div className="mt-2 flex items-center justify-between gap-3 text-[10px] opacity-65">
                                            <span>
                                                {msg.model_id ? `${msg.model_id} · ` : ''}
                                                {(msg.input_tokens || 0) + (msg.output_tokens || 0)} tok
                                            </span>
                                            <button
                                                type="button"
                                                onClick={() => copyText(msg.id, msg.content)}
                                                className="inline-flex items-center gap-1 hover:opacity-100"
                                            >
                                                {copiedId === msg.id ? (
                                                    <Check className="w-3 h-3 text-emerald-500" />
                                                ) : (
                                                    <Copy className="w-3 h-3" />
                                                )}
                                                <span>{isAr ? 'نسخ' : 'Copy'}</span>
                                            </button>
                                        </div>
                                    )}
                                </div>

                                {msg.role === 'user' && (
                                    <div className="w-8 h-8 rounded-xl bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 flex items-center justify-center shrink-0">
                                        <User className="w-4 h-4" />
                                    </div>
                                )}
                            </div>
                        ))
                    )}

                    {sending && (
                        <div className="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                            <Loader2 className="w-4 h-4 animate-spin text-teal-600" />
                            <span>{isAr ? 'جاري التحليل والتفكير...' : 'Thinking and running tools...'}</span>
                        </div>
                    )}

                    {error && (
                        <div className="rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/30 px-4 py-2.5 text-xs text-rose-700 dark:text-rose-200">
                            {error}
                        </div>
                    )}
                </div>

                {/* AIMessageComposer */}
                <form
                    onSubmit={submit}
                    className="p-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/70 flex items-center gap-2"
                >
                    <input
                        type="text"
                        value={input}
                        onChange={(e) => setInput(e.target.value)}
                        placeholder={isAr ? 'اكتب رسالتك أو طلبك هنا...' : 'Ask a question or request an action...'}
                        disabled={sending}
                        className="flex-1 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-teal-500"
                    />
                    <button
                        type="submit"
                        disabled={sending || !input.trim()}
                        className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white text-sm font-semibold transition"
                    >
                        <Send className="w-4 h-4" />
                        <span>{isAr ? 'إرسال' : 'Send'}</span>
                    </button>
                </form>
            </div>
        </div>
    );
}
