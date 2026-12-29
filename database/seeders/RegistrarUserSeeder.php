<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class RegistrarUserSeeder extends Seeder
{
    public function run(): void
    {
        // تُؤخذ بيانات مسؤول التسجيل من الإعدادات لتجنب تضمينها في الشيفرة.
        $email = env('VERIXA_REGISTRAR_EMAIL');
        $password = env('VERIXA_REGISTRAR_PASSWORD');

        // لا ينشئ الحساب إلا عند تهيئة البريد وكلمة المرور معًا.
        if (! $email || ! $password) {
            return;
        }

        // لا يخفض هذا البذر صلاحية حساب عادل بعد تعيينه مديرًا.
        $user = User::firstOrNew(['email' => $email]);
        $user->fill([
            'name' => env('VERIXA_REGISTRAR_NAME', 'عادل الحاج'),
            'password' => $password,
            'role' => $user->role === 'admin' ? 'admin' : 'registrar',
        ]);
        $user->save();
    }
}
