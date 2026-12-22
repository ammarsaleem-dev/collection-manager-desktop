<?php

use App\Models\User;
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


use App\Models\CollectionCase;
use App\Models\CollectionPromise;
use App\Models\User;
use App\Services\WhatsAppCloudService;
use Illuminate\Support\Facades\Schedule;

Artisan::command('collection:send-reminders', function (WhatsAppCloudService $whatsapp) {
    $count = 0;
    $promises = CollectionPromise::with('collectionCase.customer')
        ->whereIn('status', ['pending', 'partial'])
        ->whereDate('promised_at', '<=', today())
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

    $this->info('تمت معالجة تنبيهات الوعود. الرسائل المرسلة: '.$count);
})->purpose('Send daily WhatsApp reminders to collection employees');

Schedule::command('collection:send-reminders')->dailyAt('09:00')->timezone('Asia/Baghdad');
