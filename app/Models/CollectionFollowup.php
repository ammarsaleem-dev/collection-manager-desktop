<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionFollowup extends Model
{
    protected $fillable = ['collection_case_id', 'created_by', 'channel', 'outcome', 'notes', 'followed_up_at', 'next_followup_at'];

    protected function casts(): array
    {
        return ['followed_up_at' => 'datetime', 'next_followup_at' => 'datetime'];
    }

    public function collectionCase(): BelongsTo { return $this->belongsTo(CollectionCase::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
