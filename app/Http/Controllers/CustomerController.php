<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $customers = Customer::query()
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where(fn ($sub) => $sub->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")))
            ->withCount('collectionCases')->latest()->paginate(15)->withQueryString();

        return Inertia::render('Customers/Index', ['customers' => $customers, 'filters' => $request->only('q')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:customers,code'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);
        Customer::create($data);
        return back()->with('success', 'تمت إضافة الزبون بنجاح.');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:customers,code,'.$customer->id],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);
        $customer->update($data);
        return back()->with('success', 'تم تحديث بيانات الزبون.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->collectionCases()->exists()) {
            return back()->withErrors(['customer' => 'لا يمكن حذف زبون لديه ملفات تحصيل.']);
        }
        $customer->delete();
        return back()->with('success', 'تم حذف الزبون.');
    }
}
