<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptAllocation extends Model
{
    protected $fillable = ['receipt_id', 'collection_case_id', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    public function receipt(): BelongsTo { return $this->belongsTo(Receipt::class); }
    public function collectionCase(): BelongsTo { return $this->belongsTo(CollectionCase::class); }
}
