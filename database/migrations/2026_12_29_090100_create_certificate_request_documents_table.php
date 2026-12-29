<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ينشئ جدولًا لحفظ ملفات المرفقات المرتبطة بطلب التوثيق (مثل كشف الدرجات أو الهوية).
    public function up(): void
    {
        Schema::create('certificate_request_documents', function (Blueprint $table) {
            $table->id();
            // الربط بطلب التوثيق، ومن قام برفع هذا الملف.
            $table->foreignId('certificate_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            // نوع المستند، اسمه الأصلي، مسار التخزين، والمعلومات الفنية (MIME، الحجم، بصمة SHA256).
            $table->string('document_type', 30);
            $table->string('original_name');
            $table->string('path')->unique();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->char('sha256', 64);
            $table->timestamp('created_at')->useCurrent();

            // فهرس للوصول السريع لمستندات طلب معين بناءً على نوعها.
            $table->index(['certificate_request_id', 'document_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_request_documents');
    }
};
