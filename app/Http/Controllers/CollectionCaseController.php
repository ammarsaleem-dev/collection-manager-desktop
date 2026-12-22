<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\Customer;
use App\Services\CollectionAccess;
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
            ->when($request->user()->role === 'representative', fn ($q) => $q->where('assigned_to', $request->user()->id))
            ->when($request->user()->role === 'supervisor', fn ($q) => $q->where(fn ($scope) => $scope->where('assigned_to', $request->user()->id)->orWhere('supervisor_id', $request->user()->id)->orWhereHas('assignee', fn ($a) => $a->where('supervisor_id', $request->user()->id))))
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

    public function show(CollectionCase $case, \App\Services\CollectionAccess $access): Response
    {
        abort_unless($access->allows(request()->user(), $case), 403);
        return Inertia::render('Cases/Show', [
            'case' => $case->load(['customer', 'assignee', 'followups.creator', 'promises.creator', 'receiptAllocations.receipt']),
            'can_review_receipts' => in_array(request()->user()->role, ['manager', 'supervisor'], true),
        ]);
    }

    public function close(CollectionCase $case, \App\Services\CollectionAccess $access): RedirectResponse
    {
        abort_unless($access->allows(request()->user(), $case), 403);
        if ($case->remaining_amount > 0) {
            return back()->withErrors(['case' => 'لا يمكن إغلاق الملف قبل تسوية كامل المبلغ.']);
        }
        $case->update(['status' => 'closed']);
        return back()->with('success', 'تم إغلاق ملف التحصيل.');
    }
}
