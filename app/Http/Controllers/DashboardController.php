<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\CollectionPromise;
use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $scope = fn ($query) => $query
            ->when($user->role === 'representative', fn ($q) => $q->where('assigned_to', $user->id))
            ->when($user->role === 'supervisor', fn ($q) => $q->where(fn ($s) => $s->where('assigned_to', $user->id)->orWhere('supervisor_id', $user->id)->orWhereHas('assignee', fn ($a) => $a->where('supervisor_id', $user->id))));

        $caseQuery = $scope(CollectionCase::query());
        $promiseQuery = CollectionPromise::whereHas('collectionCase', $scope);

        return Inertia::render('Dashboard', [
            'stats' => [
                'customers' => $user->role === 'manager' ? Customer::count() : (clone $caseQuery)->distinct('customer_id')->count('customer_id'),
                'open_cases' => (clone $caseQuery)->where('status', 'open')->count(),
                'total_debt' => (int) (clone $caseQuery)->sum('original_amount') - (int) (clone $caseQuery)->sum('paid_amount'),
                'due_promises' => (clone $promiseQuery)->whereIn('status', ['pending', 'partial'])->where('reminders_paused', false)->whereDate('promised_at', '<=', today())->count(),
            ],
            'recentCases' => (clone $caseQuery)->with('customer')->latest()->limit(8)->get(),
        ]);
    }
}
