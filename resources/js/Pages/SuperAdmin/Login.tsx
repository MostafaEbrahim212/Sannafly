import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { useTranslation } from '@/lib/i18n';

export default function Login() {
    const { locale, dir } = useTranslation();
    const ar = locale === 'ar';

    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/super-admin/login');
    };

    return (
        <div dir={dir} className="flex min-h-screen items-center justify-center bg-slate-950 px-4 text-slate-100">
            <Head title={ar ? 'دخول إدارة المنصة — Super Admin' : 'Super Admin Login — Sannafly'} />
            <div className="w-full max-w-md rounded-2xl border border-white/10 bg-slate-900 p-8 shadow-2xl">
                <div className="flex items-center gap-3">
                    <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-white">
                        <ShieldCheck className="h-5 w-5" />
                    </div>
                    <div>
                        <h1 className="text-lg font-bold">{ar ? 'إدارة منصة Sannafly' : 'Sannafly Platform Admin'}</h1>
                        <p className="text-xs text-slate-400">{ar ? 'بوابة السوبر أدمن المعزولة' : 'Isolated Super Admin Portal'}</p>
                    </div>
                </div>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-300">{ar ? 'البريد الإلكتروني' : 'Email'}</label>
                        <input
                            type="email"
                            value={form.data.email}
                            onChange={(e) => form.setData('email', e.target.value)}
                            className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                            required
                        />
                        {form.errors.email && <p className="mt-1 text-xs text-rose-400">{form.errors.email}</p>}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-300">{ar ? 'كلمة المرور' : 'Password'}</label>
                        <input
                            type="password"
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                            className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                            required
                        />
                    </div>

                    <button
                        type="submit"
                        disabled={form.processing}
                        className="w-full rounded-xl bg-emerald-600 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500"
                    >
                        {ar ? 'دخول لوحة المنصة' : 'Sign In to Super Admin'}
                    </button>
                </form>

                <div className="mt-5 text-center text-xs text-slate-500">
                    <Link href="/" className="hover:text-slate-300">
                        {ar ? '← العودة للصفحة الرئيسية' : '← Back to Platform Home'}
                    </Link>
                </div>
            </div>
        </div>
    );
}
