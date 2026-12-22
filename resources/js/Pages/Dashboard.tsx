import { Head, Link, router } from '@inertiajs/react';

type Props = { stats: { customers: number; open_cases: number; total_debt: number; due_promises: number }; recentCases: any[]; auth?: {user?:{role:string}|null} };
const money = (value: number) => new Intl.NumberFormat('ar-IQ').format(value) + ' د.ع';

export default function Dashboard({ stats, recentCases, auth }: Props) {
    const cards = [['الزبائن', stats.customers], ['ملفات التحصيل المفتوحة', stats.open_cases], ['إجمالي المتبقي', money(stats.total_debt)], ['وعود مستحقة اليوم', stats.due_promises]];
    return (
        <>
            <Head title="لوحة التحكم" />
            <main dir="rtl" className="min-h-screen bg-slate-100 p-6 text-slate-900 md:p-10">
                <header className="mb-8 flex flex-wrap items-center justify-between gap-4">
                    <div><p className="text-sm text-slate-500">إدارة الديون والمتابعة</p><h1 className="text-3xl font-bold">لوحة التحكم</h1></div>
                    <nav className="flex flex-wrap gap-2"><Link className="rounded-lg bg-white px-4 py-2 shadow-sm" href="/customers">الزبائن</Link><Link className="rounded-lg bg-white px-4 py-2 shadow-sm" href="/cases">ملفات التحصيل</Link>{(auth?.user?.role==='manager'||auth?.user?.role==='supervisor')&&<Link className="rounded-lg bg-white px-4 py-2 shadow-sm" href="/reports">التقارير</Link>}{auth?.user?.role==='manager'&&<Link className="rounded-lg bg-white px-4 py-2 shadow-sm" href="/employees">الموظفون</Link>}{auth?.user?.role==='manager'&&<Link className="rounded-lg bg-white px-4 py-2 shadow-sm" href="/audit-logs">سجل التدقيق</Link>}{(auth?.user?.role==='manager'||auth?.user?.role==='supervisor')&&<Link className="rounded-lg bg-white px-4 py-2 shadow-sm" href="/notifications">تنبيهات واتساب</Link>}<button onClick={()=>router.post('/logout')} className="rounded-lg border border-slate-300 px-4 py-2">خروج</button></nav>
                </header>
                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {cards.map(([label, value]) => <article key={String(label)} className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><p className="text-sm text-slate-500">{label}</p><p className="mt-3 text-2xl font-bold">{value}</p></article>)}
                </section>
                <section className="mt-8 rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="mb-4 text-lg font-bold">أحدث ملفات التحصيل</h2>
                    <div className="overflow-x-auto"><table className="w-full text-right text-sm"><thead className="text-slate-500"><tr><th className="p-3">الرقم</th><th className="p-3">الزبون</th><th className="p-3">الدين</th><th className="p-3">الحالة</th></tr></thead><tbody>{recentCases.map(item => <tr className="border-t border-slate-100" key={item.id}><td className="p-3"><Link className="text-blue-700" href={'/cases/' + item.id}>{item.reference}</Link></td><td className="p-3">{item.customer?.name}</td><td className="p-3">{money(item.original_amount - item.paid_amount)}</td><td className="p-3">{item.status === 'open' ? 'مفتوح' : 'مغلق'}</td></tr>)}</tbody></table></div>
                </section>
            </main>
        </>
    );
}
