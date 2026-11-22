<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * تسجيل خدمات التطبيق.
     */
    public function register(): void
    {
        //
    }

    /**
     * تهيئة بوابات الصلاحيات المستخدمة في التطبيق.
     */
    public function boot(): void
    {
        /** قصر إصدار الشهادات على المسجلين والمديرين. */
        Gate::define('issue-certificates', fn ($user): bool => in_array($user->role, ['registrar', 'admin'], true));
        /** تخصيص بوابة الطالب للحسابات ذات دور الطالب. */
        Gate::define('student-portal', fn ($user): bool => $user->role === 'student');
    }
}
