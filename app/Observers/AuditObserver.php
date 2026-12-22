<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditObserver
{
    public function created(Model $model): void { $this->write($model, 'created', [], $model->getAttributes()); }
    public function updated(Model $model): void { $this->write($model, 'updated', $model->getOriginal(), $model->getChanges()); }
    public function deleted(Model $model): void { $this->write($model, 'deleted', $model->getOriginal(), []); }

    private function write(Model $model, string $event, array $old, array $new): void
    {
        unset($old['password'], $new['password'], $old['remember_token'], $new['remember_token']);
        AuditLog::create([
            'user_id' => Auth::id(),
            'event' => $event,
            'auditable_type' => $model::class,
            'auditable_id' => (int) $model->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => Request::ip(),
        ]);
    }
}
