<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionPromise extends Model
{
    protected $fillable = ['collection_case_id', 'created_by', 'promised_amount', 'received_amount', 'promised_at', 'status', 'notes', 'reminders_paused'];

    protected function casts(): array
    {
        return ['promised_amount' => 'integer', 'received_amount' => 'integer', 'promised_at' => 'date', 'reminders_paused' => 'boolean'];
    }

    public function collectionCase(): BelongsTo { return $this->belongsTo(CollectionCase::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
