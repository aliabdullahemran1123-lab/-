<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ينشئ جدول طلبات توثيق الشهادات لتتبع مسار المعاملة من التقديم حتى الإصدار.
    public function up(): void
    {
        Schema::create('certificate_requests', function (Blueprint $table) {
            $table->id();
            // رقم فريد للطلب؛ معرف الطالب، ومن قام بالتقديم، والموظف المسؤول عن المراجعة.
            $table->string('request_number')->unique();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            // الربط بالشهادة النهائية بعد صدورها بنجاح.
            $table->foreignId('certificate_id')->nullable()->unique()->constrained()->nullOnDelete();
            // البيانات الأكاديمية المطلوبة للتوثيق كما وردت في الطلب.
            $table->string('degree', 100);
            $table->string('faculty', 150);
            $table->string('major', 150);
            $table->decimal('gpa', 4, 2)->nullable();
            $table->date('graduation_date');
            $table->string('honors', 100);
            // حالة الطلب الحالية (مُقدم، قيد المراجعة، مكتمل، إلخ).
            $table->string('status')->default('submitted')->index();
            $table->timestamps();

            // فهارس لتحسين سرعة الاستعلام عن طلبات طالب معين أو مهام موظف محدد.
            $table->index(['student_id', 'created_at']);
            $table->index(['assigned_to', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_requests');
    }
};
