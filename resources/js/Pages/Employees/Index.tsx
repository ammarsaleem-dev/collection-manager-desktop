import { Head, Link, router, useForm } from '@inertiajs/react';

type Employee={id:number;name:string;username:string;role:string;phone:string|null;is_active:boolean;department_id:number|null;supervisor_id:number|null;department?:{name:string}|null};
type Props={employees:Employee[];departments:{id:number;name:string}[]};

export default function EmployeesIndex({employees,departments}:Props){
 const form=useForm({name:'',username:'',password:'',role:'representative',phone:'',department_id:'',supervisor_id:''});
 const departmentForm=useForm({name:''});
 return <>
 <Head title="الموظفون"/>
 <main dir="rtl" className="min-h-screen bg-slate-100 p-6 text-slate-900 md:p-10">
 <Link href="/dashboard" className="text-sm text-blue-700">لوحة التحكم</Link><h1 className="my-5 text-3xl font-bold">إدارة الموظفين والصلاحيات</h1>
 <form onSubmit={e=>{e.preventDefault();departmentForm.post('/departments',{onSuccess:()=>departmentForm.reset()});}} className="mb-4 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4"><label className="text-sm">إضافة قسم جديد<input value={departmentForm.data.name} onChange={e=>departmentForm.setData('name',e.target.value)} className="mt-1 block rounded border p-2"/></label><button className="rounded bg-blue-700 px-4 py-2 text-white">إضافة القسم</button></form>
 <form onSubmit={e=>{e.preventDefault();form.post('/employees',{onSuccess:()=>form.reset()});}} className="mb-6 grid gap-3 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-3">
 <label className="text-sm">الاسم<input value={form.data.name} onChange={e=>form.setData('name',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="text-sm">اسم المستخدم<input value={form.data.username} onChange={e=>form.setData('username',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="text-sm">كلمة المرور<input type="password" value={form.data.password} onChange={e=>form.setData('password',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="text-sm">الدور<select value={form.data.role} onChange={e=>form.setData('role',e.target.value)} className="mt-1 w-full rounded border p-2"><option value="representative">مندوب</option><option value="supervisor">مشرف</option><option value="manager">مدير</option></select></label>
 <label className="text-sm">الهاتف<input value={form.data.phone} onChange={e=>form.setData('phone',e.target.value)} className="mt-1 w-full rounded border p-2"/></label>
 <label className="text-sm">المشرف المباشر<select value={form.data.supervisor_id} onChange={e=>form.setData('supervisor_id',e.target.value)} className="mt-1 w-full rounded border p-2"><option value="">بدون مشرف</option>{employees.filter(e=>e.role==='supervisor').map(e=><option key={e.id} value={e.id}>{e.name}</option>)}</select></label>
 <label className="text-sm">القسم<select value={form.data.department_id} onChange={e=>form.setData('department_id',e.target.value)} className="mt-1 w-full rounded border p-2"><option value="">بدون قسم</option>{departments.map(d=><option key={d.id} value={d.id}>{d.name}</option>)}</select></label>
 <button disabled={form.processing} className="rounded-lg bg-slate-900 px-5 py-2 text-white">إنشاء حساب الموظف</button>
 {Object.values(form.errors).map((e,i)=><p key={i} className="text-sm text-red-600">{e}</p>)}
 </form>
 <section className="overflow-x-auto rounded-xl bg-white shadow-sm"><table className="w-full text-right text-sm"><thead className="bg-slate-50"><tr>{['الموظف','اسم المستخدم','الدور','القسم','الهاتف','الحالة','إجراء'].map(x=><th key={x} className="p-4">{x}</th>)}</tr></thead><tbody>{employees.map(e=><tr key={e.id} className="border-t"><td className="p-4 font-semibold">{e.name}</td><td className="p-4">{e.username}</td><td className="p-4">{e.role==='manager'?'مدير':e.role==='supervisor'?'مشرف':'مندوب'}</td><td className="p-4">{e.department?.name||'—'}</td><td className="p-4">{e.phone||'—'}</td><td className="p-4">{e.is_active?'فعال':'موقوف'}</td><td className="p-4"><button onClick={()=>router.put('/employees/'+e.id,{name:e.name,role:e.role,phone:e.phone||'',department_id:e.department_id??'',supervisor_id:e.supervisor_id??'',is_active:!e.is_active,password:''})} className="text-blue-700 underline">{e.is_active?'إيقاف':'تفعيل'}</button></td></tr>)}</tbody></table></section>
 </main></>;
}
