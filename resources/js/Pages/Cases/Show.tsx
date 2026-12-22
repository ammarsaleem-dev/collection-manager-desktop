import { Head, Link, router, useForm } from '@inertiajs/react';

type Props={case:{id:number;reference:string;original_amount:number;paid_amount:number;remaining_amount:number;status:string;customer:{name:string;phone:string|null};followups:any[];promises:any[];receiptAllocations:any[]};can_review_receipts:boolean};
const money=(n:number)=>new Intl.NumberFormat('ar-IQ').format(n)+' د.ع';

export default function CaseShow({case:item,can_review_receipts}:Props){
 const follow=useForm({channel:'phone',outcome:'contacted',notes:'',followed_up_at:new Date().toISOString().slice(0,16),next_followup_at:''});
 const promise=useForm({promised_amount:'',promised_at:new Date().toISOString().slice(0,10),notes:''});
 const receipt=useForm({receipt_number:'',amount:'',received_at:new Date().toISOString().slice(0,16),notes:''});
 return <>
 <Head title={'ملف '+item.reference}/>
 <main dir="rtl" className="min-h-screen bg-slate-100 p-6 text-slate-900 md:p-10">
 <Link href="/cases" className="text-sm text-blue-700">العودة إلى ملفات التحصيل</Link>
 <header className="my-6"><div className="flex flex-wrap items-center gap-3"><h1 className="text-3xl font-bold">{item.reference}</h1><span className={item.status==='open'?'rounded-full bg-emerald-100 px-3 py-1 text-sm text-emerald-800':'rounded-full bg-slate-200 px-3 py-1 text-sm text-slate-700'}>{item.status==='open'?'مفتوح':'مغلق'}</span></div><p className="mt-2 text-slate-500">{item.customer.name} · {item.customer.phone||'لا يوجد هاتف'}</p></header>
 <section className="mb-6 grid gap-4 sm:grid-cols-3">{[['الدين الأصلي',money(item.original_amount)],['المقبوض',money(item.paid_amount)],['المتبقي',money(item.remaining_amount)]].map(([k,v])=><article key={k} className="rounded-xl bg-white p-5 shadow-sm"><p className="text-sm text-slate-500">{k}</p><p className="mt-2 text-xl font-bold">{v}</p></article>)}</section>
 {item.status==='open' ? <>
 <section className="grid gap-6 xl:grid-cols-2">
 <form onSubmit={e=>{e.preventDefault();follow.post('/cases/'+item.id+'/followups',{preserveScroll:true,onSuccess:()=>follow.reset('notes','next_followup_at')});}} className="rounded-xl bg-white p-5 shadow-sm">
 <h2 className="mb-4 text-lg font-bold">تسجيل متابعة جديدة</h2>
 <label className="mb-3 block text-sm">وسيلة التواصل<select value={follow.data.channel} onChange={e=>follow.setData('channel',e.target.value)} className="mt-1 w-full rounded border p-2"><option value="phone">اتصال</option><option value="visit">زيارة</option><option value="whatsapp">واتساب</option><option value="other">أخرى</option></select></label>
 <label className="mb-3 block text-sm">النتيجة<select value={follow.data.outcome} onChange={e=>follow.setData('outcome',e.target.value)} className="mt-1 w-full rounded border p-2"><option value="contacted">تم التواصل</option><option value="no_answer">لم يرد</option><option value="postponed">طلب تأجيل</option><option value="dispute">اعتراض على الحساب</option><option value="partial_payment">أفاد بتسديد جزئي (يتطلب سند قبض)</option></select></label>
 <label className="mb-3 block text-sm">ملاحظات<textarea value={follow.data.notes} onChange={e=>follow.setData('notes',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="mb-3 block text-sm">موعد المتابعة القادم<input type="datetime-local" value={follow.data.next_followup_at} onChange={e=>follow.setData('next_followup_at',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <button className="rounded bg-blue-700 px-5 py-2 text-white">حفظ المتابعة</button>
 {Object.values(follow.errors).map((error,i)=><p key={i} className="mt-2 text-sm text-red-600">{error}</p>)}
 </form>
 <form onSubmit={e=>{e.preventDefault();promise.post('/cases/'+item.id+'/promises',{preserveScroll:true,onSuccess:()=>promise.reset('promised_amount','notes')});}} className="rounded-xl bg-white p-5 shadow-sm">
 <h2 className="mb-4 text-lg font-bold">تسجيل وعد تسديد</h2>
 <label className="mb-3 block text-sm">المبلغ بالدينار<input type="number" min="1" max={item.remaining_amount} value={promise.data.promised_amount} onChange={e=>promise.setData('promised_amount',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="mb-3 block text-sm">تاريخ الوعد<input type="date" value={promise.data.promised_at} onChange={e=>promise.setData('promised_at',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="mb-3 block text-sm">ملاحظات<textarea value={promise.data.notes} onChange={e=>promise.setData('notes',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <button className="rounded bg-slate-900 px-5 py-2 text-white">حفظ الوعد</button>
 {Object.values(promise.errors).map((error,i)=><p key={i} className="mt-2 text-sm text-red-600">{error}</p>)}
 </form>
 </section>
 <section className="mt-6 rounded-xl bg-white p-5 shadow-sm">
 <h2 className="mb-4 text-lg font-bold">تسجيل سند قبض</h2>
 <p className="mb-4 text-sm text-slate-500">لن يتغير رصيد الدين إلا بعد اعتماد السند من المشرف أو المدير.</p>
 <form onSubmit={e=>{e.preventDefault();receipt.post('/cases/'+item.id+'/receipts',{preserveScroll:true,onSuccess:()=>receipt.reset('receipt_number','amount','notes')});}} className="grid gap-3 sm:grid-cols-2">
 <label className="text-sm">رقم السند<input value={receipt.data.receipt_number} onChange={e=>receipt.setData('receipt_number',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="text-sm">المبلغ<input type="number" min="1" max={item.remaining_amount} value={receipt.data.amount} onChange={e=>receipt.setData('amount',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="text-sm">تاريخ القبض<input type="datetime-local" value={receipt.data.received_at} onChange={e=>receipt.setData('received_at',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="text-sm">ملاحظات<input value={receipt.data.notes} onChange={e=>receipt.setData('notes',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <div><button className="rounded bg-emerald-700 px-5 py-2 text-white">تسجيل السند بانتظار الاعتماد</button></div>
 {Object.values(receipt.errors).map((error,i)=><p key={i} className="text-sm text-red-600">{error}</p>)}
 </form>
 </section>
 </> : <div className="rounded-xl border border-slate-200 bg-white p-5 text-slate-600">هذا الملف مغلق؛ تم إيقاف إضافة متابعات أو وعود أو سندات جديدة.</div>}
 <section className="mt-6 rounded-xl bg-white p-5 shadow-sm">
 <h2 className="mb-4 text-lg font-bold">سجل سندات القبض</h2>
 <div>{item.receiptAllocations?.length?item.receiptAllocations.map(a=><div key={a.id} className="border-t py-2 text-sm">{a.receipt.receipt_number} · {money(a.amount)} · {a.receipt.status==='approved'?'معتمد':a.receipt.status==='rejected'?'مرفوض':'بانتظار الاعتماد'} {can_review_receipts && a.receipt.status==='pending' && <span className="mr-3 inline-flex gap-2"><button type="button" onClick={()=>router.post('/receipts/'+a.receipt.id+'/approve')} className="text-emerald-700 underline">اعتماد</button><button type="button" onClick={()=>router.post('/receipts/'+a.receipt.id+'/reject')} className="text-red-700 underline">رفض</button></span>}</div>):<p className="text-sm text-slate-500">لا توجد سندات قبض.</p>}</div>
 </section>
 <section className="mt-6 grid gap-6 xl:grid-cols-2">
 <article className="rounded-xl bg-white p-5 shadow-sm"><h2 className="mb-4 text-lg font-bold">سجل المتابعات</h2>{item.followups.length?item.followups.map(f=><div key={f.id} className="border-b py-3 last:border-0"><p className="font-semibold">{f.outcome} · {new Date(f.followed_up_at).toLocaleString('ar-IQ')}</p><p className="mt-1 text-sm text-slate-600">{f.notes||'بدون ملاحظات'}</p></div>):<p className="text-sm text-slate-500">لا توجد متابعات مسجلة.</p>}</article>
 <article className="rounded-xl bg-white p-5 shadow-sm"><h2 className="mb-4 text-lg font-bold">وعود التسديد</h2>{item.promises.length?item.promises.map(p=><div key={p.id} className="border-b py-3 last:border-0"><p className="font-semibold">{money(p.promised_amount)} · {p.promised_at}</p><p className="text-sm text-slate-600">المستلم: {money(p.received_amount)} · الحالة: {p.status}</p><p className="mt-1 text-sm">{p.notes}</p></div>):<p className="text-sm text-slate-500">لا توجد وعود مسجلة.</p>}</article>
 </section>
 </main></>;
}
