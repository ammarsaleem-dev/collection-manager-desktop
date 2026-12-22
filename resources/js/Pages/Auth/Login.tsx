import { Head, useForm } from '@inertiajs/react';

export default function Login() {
    const form = useForm({ username: '', password: '', remember: true });
    return (
        <>
            <Head title="تسجيل الدخول" />
            <main className="flex min-h-screen items-center justify-center bg-slate-100 px-4" dir="rtl">
                <form onSubmit={(event) => { event.preventDefault(); form.post('/login'); }} className="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
                    <h1 className="mb-2 text-2xl font-bold text-slate-900">نظام متابعة التحصيل</h1>
                    <p className="mb-7 text-sm text-slate-500">سجّل الدخول للمتابعة وإدارة الديون</p>
                    <label className="mb-2 block text-sm font-medium text-slate-700">اسم المستخدم</label>
                    <input value={form.data.username} onChange={e => form.setData('username', e.target.value)} className="mb-4 w-full rounded-lg border border-slate-300 px-3 py-3 text-slate-900" />
                    {form.errors.username && <p className="mb-3 text-sm text-red-600">{form.errors.username}</p>}
                    <label className="mb-2 block text-sm font-medium text-slate-700">كلمة المرور</label>
                    <input type="password" value={form.data.password} onChange={e => form.setData('password', e.target.value)} className="mb-5 w-full rounded-lg border border-slate-300 px-3 py-3 text-slate-900" />
                    <label className="mb-6 flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" checked={form.data.remember} onChange={e => form.setData('remember', e.target.checked)} /> تذكرني</label>
                    <button disabled={form.processing} className="w-full rounded-lg bg-slate-900 py-3 font-semibold text-white disabled:opacity-50">دخول</button>
                </form>
            </main>
        </>
    );
}
