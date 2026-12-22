<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FollowupController extends Controller
{
    public function store(Request $request, CollectionCase $case): RedirectResponse
    {
        $data = $request->validate([
            'channel' => ['required', 'in:phone,visit,whatsapp,other'],
            'outcome' => ['required', 'in:contacted,no_answer,postponed,dispute,partial_payment,paid'],
            'notes' => ['nullable', 'string'],
            'followed_up_at' => ['required', 'date'],
            'next_followup_at' => ['nullable', 'date', 'after:followed_up_at'],
        ]);
        $data['created_by'] = $request->user()->id;
        $case->followups()->create($data);
        return back()->with('success', 'تم تسجيل نتيجة المتابعة.');
    }
}
