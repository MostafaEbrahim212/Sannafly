export function saasStatusLabel(status: string | null | undefined, locale: 'ar' | 'en'): string {
    const ar = locale === 'ar';
    switch ((status ?? '').toLowerCase()) {
        case 'active':
            return ar ? 'نشط' : 'Active';
        case 'trialing':
            return ar ? 'فترة تجريبية' : 'Trialing';
        case 'pending':
            return ar ? 'قيد المراجعة' : 'Pending';
        case 'past_due':
            return ar ? 'فترة سماح' : 'Past Due';
        case 'suspended':
            return ar ? 'موقوف' : 'Suspended';
        case 'expired':
            return ar ? 'منتهي' : 'Expired';
        case 'archived':
            return ar ? 'مؤرشف' : 'Archived';
        case 'cancelled':
            return ar ? 'ملغي' : 'Cancelled';
        case 'paid':
            return ar ? 'مدفوع' : 'Paid';
        case 'failed':
            return ar ? 'فاشل / مرفوض' : 'Failed';
        default:
            return status || '—';
    }
}

export function saasStatusBadge(status: string | null | undefined): string {
    switch ((status ?? '').toLowerCase()) {
        case 'active':
        case 'paid':
            return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'trialing':
            return 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300';
        case 'pending':
        case 'past_due':
            return 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300';
        case 'suspended':
        case 'expired':
        case 'failed':
        case 'cancelled':
            return 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300';
        default:
            return 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300';
    }
}
