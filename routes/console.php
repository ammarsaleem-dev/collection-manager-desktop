<?php

use App\Models\User;
use App\Models\CollectionPromise;
use App\Models\CollectionCase;
use App\Models\CollectionFollowup;
use App\Models\CollectionEscalation;
use App\Services\WhatsAppCloudService;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

Artisan::command('about:project', function () {
    $this->info('Collection Manager Desktop');
    $this->line('Independent local-first debt collection application.');
})->purpose('Display project information');

Artisan::command('app:create-admin', function () {
    if (User::where('role', 'manager')->exists()) {
        if (! $this->confirm('يوجد مدير بالفعل. هل تريد إنشاء مدير إضافي؟', false)) return;
    }
    $name = $this->ask('اسم المدير');
    $username = $this->ask('اسم المستخدم');
    $password = $this->secret('كلمة المرور (8 أحرف على الأقل)');
    if (strlen((string) $password) < 8) {
        $this->error('كلمة المرور يجب أن تكون 8 أحرف على الأقل.');
        return;
    }
    if (User::where('username', $username)->exists()) {
        $this->error('اسم المستخدم مستخدم مسبقاً.');
        return;
    }
    User::create([
        'name' => $name,
        'username' => $username,
        'password' => Hash::make($password),
        'role' => 'manager',
        'is_active' => true,
    ]);
    $this->info('تم إنشاء حساب المدير بنجاح.');
})->purpose('Create the first manager account securely');

Artisan::command('collection:send-reminders', function (WhatsAppCloudService $whatsapp) {
    $count = 0;
    $promises = CollectionPromise::with('collectionCase.customer')
        ->whereIn('status', ['pending', 'partial'])
        ->where('reminders_paused', false)
        ->whereDate('promised_at', '<=', today())
        ->whereHas('collectionCase', fn ($q) => $q->where('status', 'open'))
        ->get();

    foreach ($promises as $promise) {
        $case = $promise->collectionCase;
        $recipients = collect([$case->assignee, $case->supervisor_id ? User::find($case->supervisor_id) : null])
            ->merge(User::where('role', 'manager')->where('is_active', true)->get())
            ->filter(fn ($user) => $user && $user->is_active)
            ->unique('id');

        $message = 'تنبيه تحصيل: وعد تسديد مستحق للزبون '.$case->customer->name.
            ' بمبلغ '.number_format($promise->promised_amount).' د.ع. رقم الملف '.$case->reference.
            '. المتبقي على الملف '.number_format($case->remaining_amount).' د.ع.';
        foreach ($recipients as $user) {
            if ($whatsapp->sendToEmployee($user, 'promise-'.$promise->id.'-'.today()->toDateString(), $message)) $count++;
        }
    }

    $followups = CollectionFollowup::with(['collectionCase.customer', 'collectionCase.assignee'])
        ->whereNotNull('next_followup_at')
        ->where('next_followup_at', '<=', now())
        ->whereIn('id', function ($query): void {
            $query->selectRaw('MAX(id)')->from('collection_followups')->groupBy('collection_case_id');
        })
        ->whereHas('collectionCase', fn ($q) => $q->where('status', 'open'))
        ->get();
    foreach ($followups as $followup) {
        $case = $followup->collectionCase;
        $recipients = collect([$case->assignee, $case->supervisor_id ? User::find($case->supervisor_id) : null])
            ->merge(User::where('role', 'manager')->where('is_active', true)->get())
            ->filter(fn ($user) => $user && $user->is_active)->unique('id');
        $message = 'تذكير بمتابعة مستحقة للزبون '.$case->customer->name.'، ملف '.$case->reference.
            '. موعد المتابعة المحدد: '.$followup->next_followup_at->format('Y-m-d H:i').'.';
        foreach ($recipients as $user) {
            if ($whatsapp->sendToEmployee($user, 'followup-'.$followup->id.'-'.today()->toDateString(), $message)) $count++;
        }
    }

    $this->info('تمت معالجة تنبيهات الوعود. الرسائل المرسلة: '.$count);
})->purpose('Send daily WhatsApp reminders to collection employees');

Schedule::command('collection:send-reminders')->dailyAt('09:00')->timezone('Asia/Baghdad');


Artisan::command('collection:check-escalations', function (WhatsAppCloudService $whatsapp) {
    $created = 0;
    $cases = CollectionCase::with(['customer', 'assignee'])->where('status', 'open')->get();
    foreach ($cases as $case) {
        $baseDate = $case->due_at ?? $case->opened_at;
        $daysLate = $baseDate ? (int) $baseDate->startOfDay()->diffInDays(today(), false) : 0;
        $missed = $case->promises()->whereIn('status', ['pending', 'partial'])->where('reminders_paused', false)->whereDate('promised_at', '<', today())->count();
        $level = null;
        $supervisorDays = config('collection.escalation.supervisor_days', 15);
        $managerDays = config('collection.escalation.manager_days', 60);
        $criticalDays = config('collection.escalation.critical_days', 90);
        $supervisorMissed = config('collection.escalation.supervisor_missed_promises', 2);
        $managerMissed = config('collection.escalation.manager_missed_promises', 3);

        if ($daysLate >= $criticalDays) $level = 'critical';
        elseif ($daysLate >= $managerDays || $missed >= $managerMissed) $level = 'manager';
        elseif ($daysLate >= $supervisorDays || $missed >= $supervisorMissed) $level = 'supervisor';
        if (! $level) continue;

        $reason = 'تأخر '.$daysLate.' يوماً، ووعود متأخرة غير منفذة: '.$missed;
        $escalation = CollectionEscalation::firstOrCreate(
            ['collection_case_id' => $case->id, 'level' => $level],
            ['reason' => $reason, 'triggered_at' => now()]
        );
        if (! $escalation->wasRecentlyCreated) continue;
        $recipients = $level === 'supervisor'
            ? collect([$case->assignee?->supervisor_id ? User::find($case->assignee->supervisor_id) : null])
            : User::where('role', 'manager')->where('is_active', true)->get();
        $message = 'تصعيد تحصيل ('.$level.'): '.$case->customer->name.'، ملف '.$case->reference.
            '. '.$reason.'. المتبقي '.number_format($case->remaining_amount).' د.ع.';
        foreach ($recipients->filter(fn ($user) => $user && $user->is_active)->unique('id') as $user) {
            $whatsapp->sendToEmployee($user, 'escalation-'.$escalation->id, $message);
        }
        $created++;
    }
    $this->info('حالات التصعيد الجديدة: '.$created);
})->purpose('Evaluate collection escalation rules and notify supervisors/managers');

Schedule::command('collection:check-escalations')->dailyAt('09:05')->timezone('Asia/Baghdad');
