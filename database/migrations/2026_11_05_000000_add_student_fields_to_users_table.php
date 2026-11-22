<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // يضيف بيانات الطالب والدور الوظيفي إلى حسابات المستخدمين.
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // رقم الطالب فريد عند إدخاله، وسنة الالتحاق اختيارية للحسابات الأخرى.
            $table->string('student_number')->nullable()->unique();
            $table->unsignedSmallInteger('enrollment_year')->nullable();
            // يحدد الدور الافتراضي للحساب ويتيح فهرسة التصفية حسبه.
            $table->string('role')->default('student')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['student_number']);
            $table->dropIndex(['role']);
            $table->dropColumn(['student_number', 'enrollment_year', 'role']);
        });
    }
};