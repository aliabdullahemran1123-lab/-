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

        // يحدّث الحساب الموجود بالبريد نفسه أو ينشئه بدور مسؤول التسجيل.
        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('VERIXA_REGISTRAR_NAME', 'مسؤول التسجيل'),
                'password' => $password,
                'role' => 'registrar',
            ]
        );
    }
}