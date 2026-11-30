import React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import { useTranslation } from '@/lib/i18n';

interface Props {
    invitations: any[];
    roles: any[];
}

export default function Invitations({ invitations, roles }: Props) {
    const { locale } = useTranslation();
    const ar = locale === 'ar';
    const form = useForm({ email: '', role_id: roles[0]?.id ?? '' });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/admin/team/invitations', { onSuccess: () => form.reset('email') });
    };

    return (
        <AdminLayout>
            <Head title={ar ? 'دعوات فريق العمل' : 'Team Invitations'} />
            <div className="space-y-6">
                <form onSubmit={submit} className="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex-1 min-w-[220px]">
                        <label className="mb-1 block text-xs font-medium">{ar ? 'البريد الإلكتروني' : 'Email'}</label>
                        <input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} className="w-full rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" required />
                        {form.errors.email && <p className="mt-1 text-xs text-rose-500">{form.errors.email}</p>}
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium">{ar ? 'الدور' : 'Role'}</label>
                        <select value={form.data.role_id} onChange={(e) => form.setData('role_id', Number(e.target.value))} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                            {roles.map((r) => (
                                <option key={r.id} value={r.id}>{r.name}</option>
                            ))}
                        </select>
                    </div>
                    <button type="submit" disabled={form.processing} className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white">
                        {ar ? 'إرسال دعوة' : 'Send Invite'}
                    </button>
                </form>

                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <table className="w-full text-sm">
                        <thead className="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/50">
                            <tr>
                                <th className="px-4 py-3 text-start">{ar ? 'البريد' : 'Email'}</th>
                                <th className="px-4 py-3 text-start">{ar ? 'الدور' : 'Role'}</th>
                                <th className="px-4 py-3 text-start">{ar ? 'الحالة' : 'Status'}</th>
                                <th className="px-4 py-3 text-end">{ar ? 'إلغاء' : 'Revoke'}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                            {invitations.map((inv) => (
                                <tr key={inv.id}>
                                    <td className="px-4 py-3">{inv.email}</td>
                                    <td className="px-4 py-3">{inv.role?.name ?? '—'}</td>
                                    <td className="px-4 py-3">{inv.accepted_at ? (ar ? 'مقبولة' : 'Accepted') : (ar ? 'معلقة' : 'Pending')}</td>
                                    <td className="px-4 py-3 text-end">
                                        {!inv.accepted_at && (
                                            <button onClick={() => router.delete(`/admin/team/invitations/${inv.id}`)} className="text-xs text-rose-600 hover:underline">
                                                {ar ? 'حذف' : 'Revoke'}
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AdminLayout>
    );
}
