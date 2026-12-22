import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

type Customer = { id:number; code:string; name:string; phone:string|null; city:string|null; collection_cases_count:number };
type Props = { customers:{data:Customer[];links:any[]}; filters:{q?:string} };

export default function CustomersIndex({ customers, filters }:Props) {
    const [open,setOpen]=useState(false);
    const [query,setQuery]=useState(filters.q ?? '');
    const form=useForm({code:'',name:'',phone:'',secondary_phone:'',province:'',city:'',address:'',notes:''});
    const submit=(e:React.FormEvent)=>{e.preventDefault();form.post('/customers',{onSuccess:()=>{setOpen(false);form.reset();}});};
    return <>
        <Head title="الزبائن"/>
        <main dir="rtl" className="min-h-screen bg-slate-100 p-6 text-slate-900 md:p-10">
            <header className="mb-7 flex flex-wrap items-center justify-between gap-3"><div><Link href="/dashboard" className="text-sm text-blue-700">لوحة التحكم</Link><h1 className="mt-2 text-3xl font-bold">الزبائن</h1></div><button onClick={()=>setOpen(!open)} className="rounded-lg bg-slate-900 px-5 py-3 text-white">إضافة زبون</button></header>
            {open && <form onSubmit={submit} className="mb-6 grid gap-3 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
                {([['code','رمز الزبون'],['name','اسم الزبون'],['phone','رقم الهاتف'],['secondary_phone','هاتف إضافي'],['province','المحافظة'],['city','المدينة'],['address','العنوان'],['notes','ملاحظات']] as const).map(([key,label])=><label key={key} className="text-sm text-slate-600">{label}<input value={form.data[key]} onChange={e=>form.setData(key,e.target.value)} className="mt-1 w-full rounded-lg border border-slate-300 p-2 text-slate-900"/></label>)}
                <div className="flex items-end gap-2"><button disabled={form.processing} className="rounded-lg bg-blue-700 px-5 py-2 text-white">حفظ</button><button type="button" onClick={()=>setOpen(false)} className="rounded-lg border px-5 py-2">إلغاء</button></div>
                {Object.values(form.errors).map((error,i)=><p key={i} className="text-sm text-red-600">{error}</p>)}
            </form>}
            <form onSubmit={e=>{e.preventDefault();router.get('/customers',{q:query},{preserveState:true});}} className="mb-4 flex gap-2"><input value={query} onChange={e=>setQuery(e.target.value)} placeholder="بحث بالاسم أو الهاتف أو الرمز" className="w-full max-w-md rounded-lg border border-slate-300 bg-white px-4 py-3"/><button className="rounded-lg border bg-white px-5">بحث</button></form>
            <section className="overflow-x-auto rounded-xl bg-white shadow-sm"><table className="w-full text-right text-sm"><thead className="bg-slate-50 text-slate-500"><tr>{['الرمز','الاسم','الهاتف','المدينة','ملفات التحصيل'].map(x=><th key={x} className="p-4">{x}</th>)}</tr></thead><tbody>{customers.data.map(c=><tr key={c.id} className="border-t"><td className="p-4">{c.code}</td><td className="p-4 font-semibold">{c.name}</td><td className="p-4">{c.phone||'—'}</td><td className="p-4">{c.city||'—'}</td><td className="p-4">{c.collection_cases_count}</td></tr>)}</tbody></table></section>
        </main>
    </>;
}
