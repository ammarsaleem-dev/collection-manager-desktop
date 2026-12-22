<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receipt extends Model
{
    protected $fillable = ['receipt_number', 'customer_id', 'amount', 'received_at', 'status', 'created_by', 'approved_by', 'approved_at', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'received_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function allocations(): HasMany { return $this->hasMany(ReceiptAllocation::class); }
}
