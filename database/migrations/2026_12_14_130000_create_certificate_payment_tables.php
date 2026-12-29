<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ينشئ جداول إعدادات الدفع، سجلات الرسوم، محاولات الدفع، وأحداث الوصول للشهادة.
    public function up(): void
    {
        Schema::create('university_payment_settings', function (Blueprint $table) {
            $table->id();
            // قيمة الرسوم الافتراضية للشهادة، والنسبة المئوية المطلوبة لإتاحتها.
            $table->decimal('default_certificate_fee', 12, 2)->default(1000);
            $table->unsignedTinyInteger('required_percentage')->default(70);
            $table->boolean('manual_unlock_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('certificate_payment_records', function (Blueprint $table) {
            $table->id();
            // ربط السجل بالشهادة؛ تتبع المبلغ الكلي والمدفوع وحالة الدفع.
            $table->foreignId('certificate_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('fee_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->unsignedTinyInteger('required_percentage');
            $table->string('status')->default('pending')->index();
            // حقول لتوثيق فك الحجب اليدوي من قبل مسؤول مع التاريخ والسبب.
            $table->foreignId('manual_unlocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('manual_unlocked_at')->nullable();
            $table->text('manual_unlock_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('certificate_payment_attempts', function (Blueprint $table) {
            $table->id();
            // تفاصيل محاولات الدفع عبر مزود الخدمة مع الرقم المرجعي والحالة.
            $table->foreignId('certificate_payment_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('provider');
            $table->string('status')->default('pending')->index();
            $table->string('reference')->unique();
            $table->json('details')->nullable();
            $table->timestamps();
        });

        Schema::create('certificate_access_events', function (Blueprint $table) {
            $table->id();
            // تتبع عمليات عرض أو تحميل الشهادة من قبل المستخدمين.
            $table->foreignId('certificate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event');
            $table->json('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_access_events');
        Schema::dropIfExists('certificate_payment_attempts');
        Schema::dropIfExists('certificate_payment_records');
        Schema::dropIfExists('university_payment_settings');
    }
};
