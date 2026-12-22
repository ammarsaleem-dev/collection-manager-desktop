<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppNotificationLog extends Model
{
    protected $fillable = ['event_key','user_id','recipient','message','status','provider_message_id','error','sent_at'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    protected function casts(): array { return ['sent_at' => 'datetime']; }
}
