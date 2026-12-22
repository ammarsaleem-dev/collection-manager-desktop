import { Head, Link } from '@inertiajs/react';

type Props={logs:{data:any[];links:{url:string|null;label:string;active:boolean}[]}};
export default function NotificationLogs({logs}:Props){
 return <>
 <Head title="سجل تنبيهات واتساب"/>
 <main dir="rtl" className="min-h-screen bg-slate-100 p-6 text-slate-900 md:p-10">
 <Link href="/dashboard" className="text-sm text-blue-700">لوحة التحكم</Link><h1 className="my-5 text-3xl font-bold">سجل تنبيهات واتساب</h1>
 <section className="overflow-x-auto rounded-xl bg-white p-5 shadow-sm"><table className="w-full text-right text-sm"><thead className="bg-slate-50"><tr>{['التاريخ','الموظف','المستلم','الحالة','الرسالة','الخطأ'].map(x=><th key={x} className="p-3">{x}</th>)}</tr></thead><tbody>{logs.data.map(log=><tr key={log.id} className="border-t align-top"><td className="p-3 whitespace-nowrap">{new Date(log.created_at).toLocaleString('ar-IQ')}</td><td className="p-3">{log.user?.name||'—'}</td><td className="p-3">{log.recipient}</td><td className="p-3">{log.status==='sent'?'تم الإرسال':log.status==='failed'?'فشل':'قيد الانتظار'}</td><td className="p-3 min-w-64">{log.message}</td><td className="p-3 text-red-700">{log.error||'—'}</td></tr>)}</tbody></table></section>
 <nav className="mt-4 flex flex-wrap gap-2">{logs.links.map((link,index)=>{const label=link.label.includes('Previous')?'السابق':link.label.includes('Next')?'التالي':link.label;return link.url?<Link key={index} href={link.url} preserveScroll className={link.active?'rounded bg-blue-700 px-3 py-2 text-white':'rounded bg-white px-3 py-2 text-slate-700'}>{label}</Link>:<span key={index} className="rounded bg-slate-200 px-3 py-2 text-slate-400">{label}</span>;})}</nav>
 </main></>;
}
