<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Services\CollectionAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FollowupController extends Controller
{
    public function store(Request $request, CollectionCase $case, CollectionAccess $access): RedirectResponse
    {
        abort_unless($access->allows($request->user(), $case), 403);
        abort_unless($case->status === 'open', 422, 'ملف التحصيل مغلق.');

        $data = $request->validate([
            'channel' => ['required', 'in:phone,visit,whatsapp,other'],
            'outcome' => ['required', 'in:contacted,no_answer,postponed,dispute,partial_payment'],
            'notes' => ['nullable', 'string'],
            'followed_up_at' => ['required', 'date'],
            'next_followup_at' => ['nullable', 'date', 'after:followed_up_at'],
        ]);

        $data['created_by'] = $request->user()->id;
        $case->followups()->create($data);

        if (in_array($data['outcome'], ['no_answer', 'postponed'], true)) {
            $case->promises()->whereIn('status', ['pending', 'partial'])->update(['reminders_paused' => true]);
        } elseif ($data['outcome'] === 'contacted') {
            $latestPromise = $case->promises()
                ->whereIn('status', ['pending', 'partial'])
                ->latest('id')
                ->first();
            $latestPromise?->update(['reminders_paused' => false]);
        }

        return back()->with('success', 'تم تسجيل نتيجة المتابعة.');
    }
}
