export default function Welcome() {
    return (
        <main className="flex min-h-screen items-center justify-center bg-slate-950 px-6 text-white">
            <section className="w-full max-w-2xl rounded-2xl border border-slate-800 bg-slate-900 p-10 text-right shadow-2xl">
                <p className="mb-3 text-sm font-semibold tracking-wide text-cyan-400">نظام إدارة التحصيل</p>
                <h1 className="mb-4 text-3xl font-bold">مرحباً بك</h1>
                <p className="leading-8 text-slate-300">
                    تم تجهيز الهيكل الأولي للتطبيق. ستتم إضافة إدارة المستخدمين والعملاء
                    وملفات التحصيل والمتابعات ووعود التسديد في المراحل التالية.
                </p>
                <div className="mt-8 rounded-xl border border-slate-700 bg-slate-800/70 p-4 text-sm text-slate-300">
                    Laravel 13 · React · Inertia.js · Tailwind CSS · SQLite
                </div>
            </section>
        </main>
    );
}
