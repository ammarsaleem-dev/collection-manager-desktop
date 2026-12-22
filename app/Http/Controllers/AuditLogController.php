<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->role === 'manager', 403);

        $logs = AuditLog::with('user:id,name')
            ->latest()
            ->paginate(40)
            ->withQueryString();

        return Inertia::render('AuditLogs/Index', ['logs' => $logs]);
    }
}
