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
