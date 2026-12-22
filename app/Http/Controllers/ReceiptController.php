<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\Receipt;
use App\Services\CollectionAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceiptController extends Controller
{
    public function store(Request $request, CollectionCase $case, CollectionAccess $access): RedirectResponse
    {
        abort_unless($access->allows($request->user(), $case), 403);
        abort_unless($case->status === 'open', 422, 'ملف التحصيل مغلق.');
        $data = $request->validate([
            'receipt_number' => ['required', 'string', 'max:60', 'unique:receipts,receipt_number'],
            'amount' => ['required', 'integer', 'min:1'],
            'received_at' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
        if ($data['amount'] > $case->remaining_amount) {
            throw ValidationException::withMessages(['amount' => 'المبلغ أكبر من المتبقي على ملف التحصيل.']);
        }
        DB::transaction(function () use ($data, $request, $case): void {
            $receipt = Receipt::create([
                'receipt_number' => $data['receipt_number'],
                'customer_id' => $case->customer_id,
                'amount' => $data['amount'],
                'received_at' => $data['received_at'],
                'created_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
            ]);
            $receipt->allocations()->create(['collection_case_id' => $case->id, 'amount' => $data['amount']]);
        });
        return back()->with('success', 'تم تسجيل سند القبض بانتظار الاعتماد.');
    }

    public function approve(Request $request, Receipt $receipt, CollectionAccess $access): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['manager', 'supervisor'], true), 403);
        DB::transaction(function () use ($request, $receipt, $access): void {
            $receipt = Receipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            if ($receipt->status !== 'pending') {
                throw ValidationException::withMessages(['receipt' => 'السند ليس بانتظار الاعتماد.']);
            }
            $receipt->load('allocations.collectionCase');
            foreach ($receipt->allocations as $allocation) {
                $case = CollectionCase::with('assignee')->whereKey($allocation->collection_case_id)->lockForUpdate()->firstOrFail();
                abort_unless($access->allows($request->user(), $case), 403);
                if ($allocation->amount > $case->remaining_amount) {
                    throw ValidationException::withMessages(['receipt' => 'تغير الرصيد المتبقي؛ تعذر اعتماد السند.']);
                }
                $case->increment('paid_amount', $allocation->amount);
                $remainingPayment = $allocation->amount;
                $promises = $case->promises()->whereIn('status', ['pending', 'partial'])->orderBy('promised_at')->orderBy('id')->lockForUpdate()->get();
                foreach ($promises as $promise) {
                    if ($remainingPayment <= 0) break;
                    $outstanding = $promise->promised_amount - $promise->received_amount;
                    if ($outstanding <= 0) continue;
                    $applied = min($outstanding, $remainingPayment);
                    $promise->increment('received_amount', $applied);
                    $promise->refresh();
                    $promise->update(['status' => $promise->received_amount >= $promise->promised_amount ? 'fulfilled' : 'partial']);
                    $remainingPayment -= $applied;
                }
                $case->refresh();
                if ($case->remaining_amount === 0) $case->update(['status' => 'closed']);
            }
            $receipt->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        });
        return back()->with('success', 'تم اعتماد سند القبض وتحديث رصيد التحصيل.');
    }

    public function reject(Request $request, Receipt $receipt, CollectionAccess $access): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['manager', 'supervisor'], true), 403);
        DB::transaction(function () use ($request, $receipt, $access): void {
            $receipt = Receipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            $receipt->load('allocations.collectionCase.assignee');
            foreach ($receipt->allocations as $allocation) {
                abort_unless($access->allows($request->user(), $allocation->collectionCase), 403);
            }
            if ($receipt->status !== 'pending') {
                throw ValidationException::withMessages(['receipt' => 'لا يمكن رفض سند تمت معالجته.']);
            }
            $receipt->update(['status' => 'rejected', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        });

        return back()->with('success', 'تم رفض سند القبض دون تغيير رصيد الدين.');
    }
}
