<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // يضيف مسار الملف الأصلي ومعرّف معاملة السجلّ الموزع للشهادة.
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            // يُحفظ الملف المصدر منفصلًا عن نسخة الشهادة الصادرة، وقد لا يتوفر.
            $table->string('source_file_path')->nullable()->after('file_path');
            // يربط الشهادة بمعاملة فريدة عند تسجيلها على الشبكة.
            $table->string('fabric_transaction_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropUnique(['fabric_transaction_id']);
            $table->dropColumn(['source_file_path', 'fabric_transaction_id']);
        });
    }
};