<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppNotificationLog extends Model
{
    protected $fillable = ['event_key','user_id','recipient','message','status','provider_message_id','error','sent_at'];
    protected function casts(): array { return ['sent_at' => 'datetime']; }
}
