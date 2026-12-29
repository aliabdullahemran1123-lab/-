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
        Gate::define('manage-staff-users', fn ($user): bool => $user->role === 'admin' && $user->is_active);
        Gate::define('view-dashboard', fn ($user): bool => $user->hasStaffPermission('view-dashboard'));
        Gate::define('issue-certificates', fn ($user): bool => $user->hasStaffPermission('issue-certificates'));
        Gate::define('manage-certificate-requests', fn ($user): bool => $user->hasStaffPermission('manage-certificate-requests'));
        Gate::define('manage-students', fn ($user): bool => $user->hasStaffPermission('manage-students'));
        Gate::define('manage-payments', fn ($user): bool => $user->hasStaffPermission('manage-payments'));
        /** تخصيص بوابة الطالب للحسابات ذات دور الطالب. */
        Gate::define('student-portal', fn ($user): bool => $user->role === 'student' && $user->is_active);
    }
}
