<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\Customer;
use App\Models\User;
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
        $user = $request->user();
        $cases = CollectionCase::with(['customer', 'assignee'])
            ->when($user->role === 'representative', fn ($q) => $q->where('assigned_to', $user->id))
            ->when($user->role === 'supervisor', fn ($q) => $q->where(fn ($scope) => $scope->where('assigned_to', $user->id)->orWhere('supervisor_id', $user->id)->orWhereHas('assignee', fn ($a) => $a->where('supervisor_id', $user->id))))
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where(fn ($search) => $search->where('reference', 'like', "%{$term}%")->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%"))))
            ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
            ->latest()->paginate(15)->withQueryString();

        $employees = User::query()
            ->where('is_active', true)
            ->when($user->role === 'manager', fn ($q) => $q->whereIn('role', ['manager', 'supervisor', 'representative']))
            ->when($user->role === 'supervisor', fn ($q) => $q->where(fn ($scope) => $scope->whereKey($user->id)->orWhere('supervisor_id', $user->id)))
            ->when($user->role === 'representative', fn ($q) => $q->whereKey($user->id))
            ->orderBy('name')->get(['id', 'name', 'role']);

        return Inertia::render('Cases/Index', [
            'cases' => $cases,
            'filters' => $request->only('q', 'status'),
            'customers' => Customer::orderBy('name')->get(['id', 'code', 'name']),
            'employees' => $employees,
            'can_assign_cases' => in_array($user->role, ['manager', 'supervisor'], true),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'original_amount' => ['required', 'integer', 'min:1'],
            'opened_at' => ['required', 'date'],
            'due_at' => ['nullable', 'date', 'after_or_equal:opened_at'],
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
            'description' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $assignee = User::where('is_active', true)->findOrFail($data['assigned_to']);

        if ($user->role === 'representative') {
            abort_unless($assignee->id === $user->id, 403);
        } elseif ($user->role === 'supervisor') {
            abort_unless($assignee->id === $user->id || $assignee->supervisor_id === $user->id, 403);
        } else {
            abort_unless(in_array($assignee->role, ['manager', 'supervisor', 'representative'], true), 422);
        }

        $data['reference'] = 'COL-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        $data['status'] = 'open';
        $data['supervisor_id'] = $assignee->role === 'representative'
            ? $assignee->supervisor_id
            : ($assignee->role === 'supervisor' ? $assignee->id : null);

        CollectionCase::create($data);
        return back()->with('success', 'تم فتح ملف التحصيل وإسناده للموظف المحدد.');
    }

    public function reassign(Request $request, CollectionCase $case, CollectionAccess $access): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['manager', 'supervisor'], true), 403);
        abort_unless($case->status === 'open', 422, 'لا يمكن إعادة إسناد ملف مغلق.');
        abort_unless($access->allows($user, $case), 403);

        $data = $request->validate([
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
        ]);
        $assignee = User::where('is_active', true)->findOrFail($data['assigned_to']);

        if ($user->role === 'supervisor') {
            abort_unless($assignee->id === $user->id || $assignee->supervisor_id === $user->id, 403);
        } else {
            abort_unless(in_array($assignee->role, ['manager', 'supervisor', 'representative'], true), 422);
        }

        $case->update([
            'assigned_to' => $assignee->id,
            'supervisor_id' => $assignee->role === 'representative'
                ? $assignee->supervisor_id
                : ($assignee->role === 'supervisor' ? $assignee->id : null),
        ]);

        return back()->with('success', 'تم تغيير الموظف المسؤول عن ملف التحصيل.');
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
