import React from 'react';
import { Gauge } from 'lucide-react';

interface AIUsageIndicatorProps {
    locale: string;
    usage: {
        messages_used: number;
        messages_limit: number;
        tokens_used: number;
        tokens_limit: number;
        estimated_cost: number;
    } | null;
}

export default function AIUsageIndicator({ locale, usage }: AIUsageIndicatorProps) {
    if (!usage) return null;
    const isAr = locale === 'ar';
    const msgPct =
        usage.messages_limit > 0 ? Math.min(100, Math.round((usage.messages_used / usage.messages_limit) * 100)) : 0;

    return (
        <div className="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 flex flex-wrap items-center justify-between gap-4">
            <div className="flex items-center gap-3">
                <div className="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-300 flex items-center justify-center">
                    <Gauge className="w-5 h-5" />
                </div>
                <div>
                    <p className="text-xs font-bold text-slate-900 dark:text-white">
                        {isAr ? 'استهلاك الذكاء الاصطناعي الشهري' : 'Monthly AI Usage'}
                    </p>
                    <p className="text-xs text-slate-500 dark:text-slate-400">
                        {usage.messages_used} / {usage.messages_limit < 0 ? '∞' : usage.messages_limit}{' '}
                        {isAr ? 'رسالة' : 'messages'} · {usage.tokens_used.toLocaleString()}{' '}
                        {isAr ? 'توكن' : 'tokens'}
                    </p>
                </div>
            </div>

            {usage.messages_limit > 0 && (
                <div className="w-48">
                    <div className="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div
                            className={`h-full rounded-full ${msgPct >= 90 ? 'bg-rose-500' : 'bg-teal-600'}`}
                            style={{ width: `${msgPct}%` }}
                        />
                    </div>
                </div>
            )}
        </div>
    );
}
