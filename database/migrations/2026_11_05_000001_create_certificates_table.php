<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ينشئ بيانات الشهادات وروابطها بحساب الطالب ومسؤول الإصدار.
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            // رقم الشهادة يعرّفها دون تكرار؛ حساب الطالب اختياري، ومسؤول الإصدار مطلوب.
            $table->string('certificate_number')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            // تحفظ هذه الحقول بيانات الخريج الأكاديمية كما تظهر في الشهادة.
            $table->string('student_name');
            $table->string('student_number')->index();
            $table->string('student_email');
            $table->string('degree');
            $table->string('faculty');
            $table->string('major');
            $table->decimal('gpa', 4, 2)->nullable();
            $table->date('graduation_date');
            $table->string('honors');
            // مسار الملف وبصمته للتحقق من سلامة النسخة، والحالة للمتابعة والبحث.
            $table->string('file_path');
            $table->char('file_hash', 64);
            $table->string('status')->default('pending_verification')->index();
            // وقت الإصدار وحقلا الإنشاء والتحديث القياسيان.
            $table->timestamp('issued_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');

    }
};