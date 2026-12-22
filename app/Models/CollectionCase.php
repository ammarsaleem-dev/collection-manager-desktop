<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectionCase extends Model
{
    use SoftDeletes;

    protected $appends = ['remaining_amount'];

    protected $fillable = ['customer_id', 'reference', 'original_amount', 'paid_amount', 'opened_at', 'due_at', 'status', 'assigned_to', 'supervisor_id', 'description'];

    protected function casts(): array
    {
        return ['original_amount' => 'integer', 'paid_amount' => 'integer', 'opened_at' => 'date', 'due_at' => 'date'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function followups(): HasMany { return $this->hasMany(CollectionFollowup::class)->latest('followed_up_at'); }
    public function promises(): HasMany { return $this->hasMany(CollectionPromise::class)->latest('promised_at'); }
    public function receiptAllocations(): HasMany { return $this->hasMany(ReceiptAllocation::class); }

    public function getRemainingAmountAttribute(): int
    {
        return max(0, $this->original_amount - $this->paid_amount);
    }
}
