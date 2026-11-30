import React from 'react';
import { Head, useForm } from '@inertiajs/react';
import { useTranslation } from '@/lib/i18n';

interface Props {
    invitation: any;
}

export default function AcceptInvitation({ invitation }: Props) {
    const { locale, dir } = useTranslation();
    const ar = locale === 'ar';
    const form = useForm({ name: '', password: '' });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(`/saas/invitations/${invitation.token}`);
    };

    return (
        <div dir={dir} className="flex min-h-screen items-center justify-center bg-slate-50 px-4 dark:bg-slate-950 dark:text-slate-100">
            <Head title={ar ? 'قبول الدعوة' : 'Accept Team Invitation'} />
            <form onSubmit={submit} className="w-full max-w-md space-y-4 rounded-2xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h1 className="text-xl font-bold">{ar ? `انضم إلى ${invitation.tenant?.name}` : `Join ${invitation.tenant?.name}`}</h1>
                <p className="text-sm text-slate-500">{invitation.email}</p>
                <div>
                    <label className="mb-1 block text-sm font-medium">{ar ? 'الاسم' : 'Your Name'}</label>
                    <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                    {form.errors.name && <p className="mt-1 text-xs text-rose-500">{form.errors.name}</p>}
                </div>
                <div>
                    <label className="mb-1 block text-sm font-medium">{ar ? 'كلمة المرور' : 'Password'}</label>
                    <input type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                    {form.errors.password && <p className="mt-1 text-xs text-rose-500">{form.errors.password}</p>}
                </div>
                <button type="submit" disabled={form.processing} className="w-full rounded-xl bg-emerald-600 py-2.5 text-sm font-semibold text-white">
                    {ar ? 'تفعيل الحساب والدخول' : 'Activate Account'}
                </button>
            </form>
        </div>
    );
}
