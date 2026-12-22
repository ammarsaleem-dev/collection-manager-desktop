<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppNotificationLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless(in_array($request->user()->role, ['manager','supervisor'], true), 403);
        $logs = WhatsAppNotificationLog::with('user:id,name')
            ->latest()->paginate(30)->withQueryString();
        return Inertia::render('Notifications/Index', ['logs' => $logs]);
    }
}
