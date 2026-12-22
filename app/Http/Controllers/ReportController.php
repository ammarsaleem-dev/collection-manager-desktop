<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\CollectionPromise;
use App\Models\Receipt;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless(in_array($request->user()->role, ['manager', 'supervisor'], true), 403);
        $user = $request->user();
        $scope = fn ($q) => $q->when($user->role === 'supervisor', fn ($query) => $query->where(fn ($s) => $s->where('assigned_to', $user->id)->orWhere('supervisor_id', $user->id)->orWhereHas('assignee', fn ($a) => $a->where('supervisor_id', $user->id))));
        $from = $request->date('from')?->startOfDay();
        $to = $request->date('to')?->endOfDay();
        $cases = $scope(CollectionCase::query())
            ->when($from, fn ($q) => $q->where('opened_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('opened_at', '<=', $to));

        $promises = CollectionPromise::whereHas('collectionCase', $scope)
            ->when($from, fn ($q) => $q->where('promised_at', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('promised_at', '<=', $to->toDateString()));

        return Inertia::render('Reports/Index', [
            'filters' => $request->only('from', 'to'),
            'summary' => [
                'cases' => (clone $cases)->count(),
                'original' => (int) (clone $cases)->sum('original_amount'),
                'paid' => (int) (clone $cases)->sum('paid_amount'),
                'remaining' => (int) (clone $cases)->sum('original_amount') - (int) (clone $cases)->sum('paid_amount'),
                'promises' => (clone $promises)->count(),
                'fulfilled' => (clone $promises)->where('status', 'fulfilled')->count(),
            ],
            'byRepresentative' => (clone $cases)->selectRaw('assigned_to, COUNT(*) as cases_count, SUM(original_amount) as original_amount, SUM(paid_amount) as paid_amount')->with('assignee:id,name')->groupBy('assigned_to')->get(),
            'pendingReceipts' => Receipt::where('status', 'pending')->whereHas('allocations.collectionCase', $scope)->count(),
        ]);
    }
}
