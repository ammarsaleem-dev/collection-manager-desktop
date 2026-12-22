import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

type CaseRow={id:number;reference:string;original_amount:number;paid_amount:number;status:string;customer:{name:string};assignee?:{id:number;name:string}|null};
type EmployeeOption={id:number;name:string;role:string};
type Props={cases:{data:CaseRow[];links:{url:string|null;label:string;active:boolean}[]};filters:{q?:string;status?:string};customers:{id:number;code:string;name:string}[];employees:EmployeeOption[];can_assign_cases:boolean};
const money=(n:number)=>new Intl.NumberFormat('ar-IQ').format(n)+' د.ع';

export default function CasesIndex({cases,filters,customers,employees,can_assign_cases}:Props){
 const [open,setOpen]=useState(false); const [q,setQ]=useState(filters.q??''); const [status,setStatus]=useState(filters.status??'');
 const defaultAssignee=employees.find(e=>e.role==='representative')?.id??employees[0]?.id??'';
 const form=useForm({customer_id:'',original_amount:'',opened_at:new Date().toISOString().slice(0,10),due_at:'',assigned_to:String(defaultAssignee),description:''});
 const submit=(e:React.FormEvent)=>{e.preventDefault();form.post('/cases',{onSuccess:()=>{setOpen(false);form.reset();}});};
 return <>
 <Head title="ملفات التحصيل"/>
 <main dir="rtl" className="min-h-screen bg-slate-100 p-6 text-slate-900 md:p-10">
 <header className="mb-7 flex flex-wrap items-center justify-between gap-3"><div><Link href="/dashboard" className="text-sm text-blue-700">لوحة التحكم</Link><h1 className="mt-2 text-3xl font-bold">ملفات التحصيل</h1></div><button onClick={()=>setOpen(!open)} className="rounded-lg bg-slate-900 px-5 py-3 text-white">فتح ملف تحصيل</button></header>
 {open&&<form onSubmit={submit} className="mb-6 grid gap-3 rounded-xl bg-white p-5 sm:grid-cols-2">
 <label className="text-sm">الزبون<select value={form.data.customer_id} onChange={e=>form.setData('customer_id',e.target.value)} className="mt-1 w-full rounded border p-2"><option value="">اختر الزبون</option>{customers.map(c=><option key={c.id} value={c.id}>{c.code} - {c.name}</option>)}</select></label>
 <label className="text-sm">الموظف المسؤول<select value={form.data.assigned_to} onChange={e=>form.setData('assigned_to',e.target.value)} className="mt-1 w-full rounded border p-2">{employees.map(employee=><option key={employee.id} value={employee.id}>{employee.name} — {employee.role==='manager'?'مدير':employee.role==='supervisor'?'مشرف':'مندوب'}</option>)}</select></label>
 <label className="text-sm">قيمة الدين بالدينار<input type="number" min="1" value={form.data.original_amount} onChange={e=>form.setData('original_amount',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="text-sm">تاريخ فتح الملف<input type="date" value={form.data.opened_at} onChange={e=>form.setData('opened_at',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="text-sm">تاريخ الاستحقاق<input type="date" value={form.data.due_at} onChange={e=>form.setData('due_at',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="text-sm sm:col-span-2">تفاصيل<textarea value={form.data.description} onChange={e=>form.setData('description',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <div><button disabled={form.processing||employees.length===0} className="rounded bg-blue-700 px-5 py-2 text-white">حفظ الملف</button></div>
 {Object.values(form.errors).map((e,i)=><p key={i} className="text-sm text-red-600">{e}</p>)}
 </form>}
 <form onSubmit={e=>{e.preventDefault();router.get('/cases',{q,status},{preserveState:true});}} className="mb-4 flex flex-wrap gap-2"><input value={q} onChange={e=>setQ(e.target.value)} placeholder="بحث بالمرجع أو اسم الزبون" className="rounded-lg border bg-white px-4 py-3"/><select value={status} onChange={e=>setStatus(e.target.value)} className="rounded-lg border bg-white px-4"><option value="">كل الحالات</option><option value="open">مفتوح</option><option value="closed">مغلق</option></select><button className="rounded-lg border bg-white px-5">تصفية</button></form>
 <section className="overflow-x-auto rounded-xl bg-white shadow-sm"><table className="w-full text-right text-sm"><thead className="bg-slate-50 text-slate-500"><tr>{['المرجع','الزبون','الموظف المسؤول','الدين الأصلي','المتبقي','الحالة'].map(x=><th key={x} className="p-4">{x}</th>)}</tr></thead><tbody>{cases.data.map(c=><tr key={c.id} className="border-t"><td className="p-4"><Link className="font-semibold text-blue-700" href={'/cases/'+c.id}>{c.reference}</Link></td><td className="p-4">{c.customer.name}</td><td className="p-4">{can_assign_cases?<select disabled={c.status!=='open'} value={c.assignee?.id??''} onChange={e=>router.patch('/cases/'+c.id+'/assignment',{assigned_to:e.target.value},{preserveScroll:true})} className="rounded border bg-white p-2">{employees.map(employee=><option key={employee.id} value={employee.id}>{employee.name}</option>)}</select>:c.assignee?.name||'—'}</td><td className="p-4">{money(c.original_amount)}</td><td className="p-4">{money(c.original_amount-c.paid_amount)}</td><td className="p-4">{c.status==='open'?'مفتوح':'مغلق'}</td></tr>)}</tbody></table></section>
 <nav className="mt-4 flex flex-wrap gap-2">{cases.links.map((link,index)=>{const label=link.label.includes('Previous')?'السابق':link.label.includes('Next')?'التالي':link.label;return link.url?<Link key={index} href={link.url} preserveScroll className={link.active?'rounded bg-blue-700 px-3 py-2 text-white':'rounded bg-white px-3 py-2 text-slate-700'}>{label}</Link>:<span key={index} className="rounded bg-slate-200 px-3 py-2 text-slate-400">{label}</span>;})}</nav>
 </main></>;
}
