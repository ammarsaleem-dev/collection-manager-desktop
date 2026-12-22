<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionEscalation extends Model
{
    protected $fillable = ['collection_case_id','level','reason','triggered_at'];
    protected function casts(): array { return ['triggered_at' => 'datetime']; }
    public function collectionCase(): BelongsTo { return $this->belongsTo(CollectionCase::class); }
}
