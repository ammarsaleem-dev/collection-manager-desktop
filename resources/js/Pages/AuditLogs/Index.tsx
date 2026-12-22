import { Head, Link } from '@inertiajs/react';

type AuditLog={id:number;event:string;auditable_type:string;auditable_id:number;old_values:Record<string,unknown>|null;new_values:Record<string,unknown>|null;ip_address:string|null;created_at:string;user?:{name:string}|null};
type Props={logs:{data:AuditLog[];links:{url:string|null;label:string;active:boolean}[]}};

const describeType=(type:string)=>type.split('\\\\').pop()||type;
const describeEvent=(event:string)=>event==='created'?'إنشاء':event==='updated'?'تعديل':event==='deleted'?'حذف':event;

export default function AuditLogsIndex({logs}:Props){
 return <>
 <Head title="سجل التدقيق"/>
 <main dir="rtl" className="min-h-screen bg-slate-100 p-6 text-slate-900 md:p-10">
 <Link href="/dashboard" className="text-sm text-blue-700">لوحة التحكم</Link>
 <h1 className="my-5 text-3xl font-bold">سجل التدقيق</h1>
 <p className="mb-4 text-sm text-slate-500">سجل للعمليات الأساسية التي تمت على بيانات النظام، مع اسم المستخدم ونوع العملية والتغييرات المسجلة.</p>
 <section className="overflow-x-auto rounded-xl bg-white p-5 shadow-sm">
 <table className="w-full text-right text-sm"><thead className="bg-slate-50"><tr>{['التاريخ','المستخدم','العملية','نوع السجل','رقم السجل','التغييرات','عنوان الشبكة'].map(x=><th key={x} className="p-3">{x}</th>)}</tr></thead>
 <tbody>{logs.data.map(log=><tr key={log.id} className="border-t align-top">
 <td className="whitespace-nowrap p-3">{new Date(log.created_at).toLocaleString('ar-IQ')}</td>
 <td className="p-3">{log.user?.name||'النظام'}</td>
 <td className="p-3">{describeEvent(log.event)}</td>
 <td className="p-3">{describeType(log.auditable_type)}</td>
 <td className="p-3">{log.auditable_id}</td>
 <td className="min-w-72 p-3"><details><summary className="cursor-pointer text-blue-700">عرض التفاصيل</summary><pre className="mt-2 max-w-xl overflow-auto whitespace-pre-wrap rounded bg-slate-50 p-3 text-xs">{JSON.stringify({قبل:log.old_values,بعد:log.new_values},null,2)}</pre></details></td>
 <td className="p-3">{log.ip_address||'—'}</td>
 </tr>)}</tbody></table>
 {logs.data.length===0&&<p className="py-6 text-center text-slate-500">لا توجد عمليات مسجلة بعد.</p>}
 </section>
 <nav className="mt-4 flex flex-wrap gap-2">{logs.links.map((link,index)=>{const label=link.label.includes('Previous')?'السابق':link.label.includes('Next')?'التالي':link.label;return link.url?<Link key={index} href={link.url} preserveScroll className={link.active?'rounded bg-blue-700 px-3 py-2 text-white':'rounded bg-white px-3 py-2 text-slate-700'}>{label}</Link>:<span key={index} className="rounded bg-slate-200 px-3 py-2 text-slate-400">{label}</span>;})}</nav>
 </main></>;
}
