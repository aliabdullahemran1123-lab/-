<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ينشئ سجلًا زمنيًا للأحداث المرتبطة بطلب التوثيق لتتبع التغييرات والملاحظات.
    public function up(): void
    {
        Schema::create('certificate_request_events', function (Blueprint $table) {
            $table->id();
            // الربط بالطلب والشخص الذي قام بالإجراء (actor_id).
            $table->foreignId('certificate_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            // نوع الحدث، وتتبع حالة الانتقال من حالة إلى أخرى.
            $table->string('event', 40);
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->nullable();
            // التحكم في ظهور التعليق (داخلي للموظفين أو عام للطالب) مع نص الرسالة.
            $table->string('visibility', 20)->default('internal');
            $table->text('message')->nullable();
            $table->timestamp('created_at')->useCurrent();

            // فهرس لعرض الخط الزمني للطلب مرتبًا حسب تاريخ الحدوث.
            $table->index(['certificate_request_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_request_events');
    }
};
