<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CollectionCaseController extends Controller
{
    public function index(Request $request): Response
    {
        $cases = CollectionCase::with(['customer', 'assignee'])
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where(fn ($search) => $search->where('reference', 'like', "%{$term}%")->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%"))))
            ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
            ->latest()->paginate(15)->withQueryString();

        return Inertia::render('Cases/Index', ['cases' => $cases, 'filters' => $request->only('q', 'status'), 'customers' => Customer::orderBy('name')->get(['id', 'code', 'name'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'original_amount' => ['required', 'integer', 'min:1'],
            'opened_at' => ['required', 'date'],
            'due_at' => ['nullable', 'date', 'after_or_equal:opened_at'],
            'description' => ['nullable', 'string'],
        ]);
        $data['reference'] = 'COL-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        $data['status'] = 'open';
        $data['assigned_to'] = $request->user()->id;
        $data['supervisor_id'] = $request->user()->supervisor_id;
        CollectionCase::create($data);
        return back()->with('success', 'تم فتح ملف التحصيل.');
    }

    public function show(CollectionCase $case): Response
    {
        return Inertia::render('Cases/Show', [
            'case' => $case->load(['customer', 'assignee', 'followups.creator', 'promises.creator', 'receiptAllocations.receipt']),
        ]);
    }

    public function close(CollectionCase $case): RedirectResponse
    {
        if ($case->remaining_amount > 0) {
            return back()->withErrors(['case' => 'لا يمكن إغلاق الملف قبل تسوية كامل المبلغ.']);
        }
        $case->update(['status' => 'closed']);
        return back()->with('success', 'تم إغلاق ملف التحصيل.');
    }
}
