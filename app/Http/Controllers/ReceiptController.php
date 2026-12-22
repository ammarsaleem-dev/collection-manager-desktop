<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\Receipt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceiptController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'receipt_number' => ['required', 'string', 'max:60', 'unique:receipts,receipt_number'],
            'customer_id' => ['required', 'exists:customers,id'],
            'collection_case_id' => ['required', 'exists:collection_cases,id'],
            'amount' => ['required', 'integer', 'min:1'],
            'received_at' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $case = CollectionCase::whereKey($data['collection_case_id'])->where('customer_id', $data['customer_id'])->firstOrFail();
        if ($data['amount'] > $case->remaining_amount) {
            throw ValidationException::withMessages(['amount' => 'المبلغ أكبر من المتبقي على ملف التحصيل.']);
        }

        DB::transaction(function () use ($data, $request): void {
            $receipt = Receipt::create([
                'receipt_number' => $data['receipt_number'],
                'customer_id' => $data['customer_id'],
                'amount' => $data['amount'],
                'received_at' => $data['received_at'],
                'created_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
            ]);
            $receipt->allocations()->create(['collection_case_id' => $data['collection_case_id'], 'amount' => $data['amount']]);
        });

        return back()->with('success', 'تم تسجيل سند القبض بانتظار اعتماد المدير أو المشرف المخوّل.');
    }

    public function approve(Request $request, Receipt $receipt): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['manager', 'supervisor'], true), 403);
        DB::transaction(function () use ($request, $receipt): void {
            $receipt = Receipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            if ($receipt->status !== 'pending') {
                throw ValidationException::withMessages(['receipt' => 'السند ليس بانتظار الاعتماد.']);
            }
            $receipt->load('allocations.collectionCase');
            foreach ($receipt->allocations as $allocation) {
                $case = CollectionCase::whereKey($allocation->collection_case_id)->lockForUpdate()->firstOrFail();
                if ($allocation->amount > $case->remaining_amount) {
                    throw ValidationException::withMessages(['receipt' => 'تغير الرصيد المتبقي؛ تعذر اعتماد السند.']);
                }
                $case->increment('paid_amount', $allocation->amount);
                $case->refresh();
                if ($case->remaining_amount === 0) {
                    $case->update(['status' => 'closed']);
                }
            }
            $receipt->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        });
        return back()->with('success', 'تم اعتماد سند القبض وتحديث رصيد التحصيل.');
    }

    public function reject(Request $request, Receipt $receipt): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['manager', 'supervisor'], true), 403);
        if ($receipt->status !== 'pending') {
            throw ValidationException::withMessages(['receipt' => 'لا يمكن رفض سند تمت معالجته.']);
        }
        $receipt->update(['status' => 'rejected', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        return back()->with('success', 'تم رفض سند القبض دون تغيير رصيد الدين.');
    }
}
