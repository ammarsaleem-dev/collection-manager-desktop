import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

type Props={filters:{from?:string;to?:string};summary:{cases:number;original:number;paid:number;remaining:number;promises:number;fulfilled:number};byRepresentative:any[];pendingReceipts:number};
const money=(n:number)=>new Intl.NumberFormat('ar-IQ').format(n)+' د.ع';

export default function ReportsIndex({filters,summary,byRepresentative,pendingReceipts}:Props){
 const [from,setFrom]=useState(filters.from??''); const [to,setTo]=useState(filters.to??'');
 return <>
 <Head title="تقارير التحصيل"/>
 <main dir="rtl" className="min-h-screen bg-slate-100 p-6 text-slate-900 md:p-10">
 <Link href="/dashboard" className="text-sm text-blue-700">لوحة التحكم</Link><h1 className="my-5 text-3xl font-bold">تقارير التحصيل</h1>
 <form onSubmit={e=>{e.preventDefault();router.get('/reports',{from,to},{preserveState:true});}} className="mb-6 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4"><label className="text-sm">من تاريخ<input type="date" value={from} onChange={e=>setFrom(e.target.value)} className="mt-1 block rounded border p-2"/></label><label className="text-sm">إلى تاريخ<input type="date" value={to} onChange={e=>setTo(e.target.value)} className="mt-1 block rounded border p-2"/></label><button className="rounded bg-slate-900 px-5 py-2 text-white">عرض التقرير</button></form>
 <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">{[['عدد الملفات',summary.cases],['إجمالي الديون',money(summary.original)],['المقبوض المعتمد',money(summary.paid)],['المتبقي',money(summary.remaining)],['وعود التسديد',summary.promises],['الوعود المنفذة',summary.fulfilled],['سندات بانتظار الاعتماد',pendingReceipts]].map(([label,value])=><article key={String(label)} className="rounded-xl bg-white p-5 shadow-sm"><p className="text-sm text-slate-500">{label}</p><p className="mt-2 text-xl font-bold">{value}</p></article>)}</section>
 <section className="mt-6 overflow-x-auto rounded-xl bg-white p-5 shadow-sm"><h2 className="mb-4 text-lg font-bold">أداء المندوبين</h2><table className="w-full text-right text-sm"><thead><tr className="text-slate-500">{['الموظف','الملفات','الدين','المقبوض','المتبقي'].map(x=><th key={x} className="p-3">{x}</th>)}</tr></thead><tbody>{byRepresentative.map((r,i)=><tr key={i} className="border-t"><td className="p-3">{r.assignee?.name||'غير معيّن'}</td><td className="p-3">{r.cases_count}</td><td className="p-3">{money(r.original_amount||0)}</td><td className="p-3">{money(r.paid_amount||0)}</td><td className="p-3">{money((r.original_amount||0)-(r.paid_amount||0))}</td></tr>)}</tbody></table></section>
 </main></>;
}
