<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\CollectionPromise;
use App\Models\Customer;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $openCases = CollectionCase::where('status', 'open');
        return Inertia::render('Dashboard', [
            'stats' => [
                'customers' => Customer::count(),
                'open_cases' => (clone $openCases)->count(),
                'total_debt' => (int) CollectionCase::sum('original_amount') - (int) CollectionCase::sum('paid_amount'),
                'due_promises' => CollectionPromise::where('status', 'pending')->whereDate('promised_at', '<=', today())->count(),
            ],
            'recentCases' => CollectionCase::with('customer')->latest()->limit(8)->get(),
        ]);
    }
}
