import React, { useEffect, useState } from 'react';
import { Bot, Loader2, MessageSquare, Send, X } from 'lucide-react';

interface StorefrontAIWidgetProps {
    locale: string;
}

interface ChatMsg {
    id: number;
    role: 'user' | 'assistant';
    content: string;
}

export default function StorefrontAIWidget({ locale }: StorefrontAIWidgetProps) {
    const isAr = locale === 'ar';
    const [config, setConfig] = useState<{
        enabled: boolean;
        assistant_name: string;
        welcome_message: string;
    } | null>(null);
    const [open, setOpen] = useState(false);
    const [mode, setMode] = useState<'shopping' | 'support'>('shopping');
    const [conversationId, setConversationId] = useState<number | null>(null);
    const [messages, setMessages] = useState<ChatMsg[]>([]);
    const [input, setInput] = useState('');
    const [sending, setSending] = useState(false);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        fetch('/ai/storefront/config')
            .then((r) => (r.ok ? r.json() : null))
            .then((data) => {
                if (data?.enabled) {
                    setConfig(data);
                    setMessages([{ id: 0, role: 'assistant', content: data.welcome_message }]);
                }
            })
            .catch(() => {});
    }, []);

    if (!config?.enabled) {
        return null;
    }

    const send = async (e: React.FormEvent) => {
        e.preventDefault();
        const text = input.trim();
        if (!text || sending) return;
        setInput('');
        setError(null);
        setMessages((prev) => [...prev, { id: Date.now(), role: 'user', content: text }]);
        setSending(true);

        try {
            const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';
            const res = await fetch('/ai/storefront/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ message: text, mode, conversation_id: conversationId }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                setError(data.error || (isAr ? 'تعذر الرد حالياً.' : 'Unable to respond right now.'));
            } else {
                setConversationId(data.conversation_id);
                setMessages((prev) => [
                    ...prev,
                    { id: data.assistant_message.id, role: 'assistant', content: data.assistant_message.content },
                ]);
            }
        } catch {
            setError(isAr ? 'حدث خطأ في الاتصال.' : 'Connection error.');
        } finally {
            setSending(false);
        }
    };

    return (
        <div className="fixed bottom-5 end-5 z-50">
            {!open ? (
                <button
                    type="button"
                    onClick={() => setOpen(true)}
                    className="inline-flex items-center gap-2 px-4 py-3 rounded-full bg-teal-600 hover:bg-teal-700 text-white shadow-xl text-sm font-semibold transition"
                    aria-label={config.assistant_name}
                >
                    <MessageSquare className="w-5 h-5" />
                    <span className="hidden sm:inline">{config.assistant_name}</span>
                </button>
            ) : (
                <div className="w-80 sm:w-96 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-2xl flex flex-col overflow-hidden">
                    <div className="px-4 py-3 bg-teal-600 text-white flex items-center justify-between">
                        <div className="flex items-center gap-2">
                            <Bot className="w-5 h-5" />
                            <span className="text-sm font-bold">{config.assistant_name}</span>
                        </div>
                        <button type="button" onClick={() => setOpen(false)} aria-label="Close">
                            <X className="w-4 h-4" />
                        </button>
                    </div>

                    <div className="px-3 py-2 border-b border-slate-200 dark:border-slate-800 flex gap-2 text-xs">
                        <button
                            type="button"
                            onClick={() => setMode('shopping')}
                            className={`px-2.5 py-1 rounded-lg font-semibold ${
                                mode === 'shopping'
                                    ? 'bg-teal-100 text-teal-800 dark:bg-teal-900/50 dark:text-teal-200'
                                    : 'text-slate-500'
                            }`}
                        >
                            {isAr ? 'مساعد التسوق' : 'Shopping'}
                        </button>
                        <button
                            type="button"
                            onClick={() => setMode('support')}
                            className={`px-2.5 py-1 rounded-lg font-semibold ${
                                mode === 'support'
                                    ? 'bg-teal-100 text-teal-800 dark:bg-teal-900/50 dark:text-teal-200'
                                    : 'text-slate-500'
                            }`}
                        >
                            {isAr ? 'الدعم الفني' : 'Support'}
                        </button>
                    </div>

                    <div className="p-3 space-y-2.5 max-h-80 overflow-y-auto text-xs">
                        {messages.map((m) => (
                            <div key={m.id} className={`flex ${m.role === 'user' ? 'justify-end' : 'justify-start'}`}>
                                <div
                                    className={`max-w-[85%] rounded-xl px-3 py-2 whitespace-pre-wrap ${
                                        m.role === 'user'
                                            ? 'bg-teal-600 text-white'
                                            : 'bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100'
                                    }`}
                                >
                                    {m.content}
                                </div>
                            </div>
                        ))}
                        {sending && (
                            <div className="flex items-center gap-1.5 text-slate-400">
                                <Loader2 className="w-3.5 h-3.5 animate-spin" />
                                <span>{isAr ? 'يكتب...' : 'Typing...'}</span>
                            </div>
                        )}
                        {error && <p className="text-rose-600 text-[11px]">{error}</p>}
                    </div>

                    <form onSubmit={send} className="p-2.5 border-t border-slate-200 dark:border-slate-800 flex gap-2">
                        <input
                            type="text"
                            value={input}
                            onChange={(e) => setInput(e.target.value)}
                            placeholder={isAr ? 'اسأل عن منتج أو عرض...' : 'Ask about products or policies...'}
                            className="flex-1 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-slate-900 dark:text-white"
                        />
                        <button
                            type="submit"
                            disabled={sending || !input.trim()}
                            className="p-2 rounded-xl bg-teal-600 text-white disabled:opacity-50"
                        >
                            <Send className="w-4 h-4" />
                        </button>
                    </form>
                </div>
            )}
        </div>
    );
}
