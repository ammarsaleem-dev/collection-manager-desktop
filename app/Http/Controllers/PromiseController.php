<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Services\CollectionAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PromiseController extends Controller
{
    public function store(Request $request, CollectionCase $case, CollectionAccess $access): RedirectResponse
    {
        abort_unless($access->allows($request->user(), $case), 403);
        abort_unless($case->status === 'open', 422, 'ملف التحصيل مغلق.');
        $data = $request->validate([
            'promised_amount' => ['required', 'integer', 'min:1', 'max:'.$case->remaining_amount],
            'promised_at' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string'],
        ]);
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'pending';
        $case->promises()->create($data);
        return back()->with('success', 'تم تسجيل وعد التسديد.');
    }
}
