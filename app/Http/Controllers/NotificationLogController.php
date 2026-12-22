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
        $user = $request->user();
        abort_unless(in_array($user->role, ['manager', 'supervisor'], true), 403);

        $logs = WhatsAppNotificationLog::with('user:id,name')
            ->when($user->role === 'supervisor', function ($query) use ($user): void {
                $teamIds = $user->teamMembers()->pluck('id')->push($user->id);
                $query->whereIn('user_id', $teamIds);
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Notifications/Index', ['logs' => $logs]);
    }
}
