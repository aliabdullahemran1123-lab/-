<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ينشئ سجلًا زمنيًا لأحداث الشهادات والجهات التي نفذتها.
    public function up(): void
    {
        Schema::create('certificate_events', function (Blueprint $table) {
            $table->id();
            // يحذف أحداث الشهادة معها، بينما يُبقي الحدث عند حذف منفّذه.
            $table->foreignId('certificate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            // اسم الحدث إلزامي، وتفاصيله الإضافية اختيارية بصيغة JSON.
            $table->string('event');
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();
            // يسرّع عرض سجل أحداث الشهادة مرتبًا حسب الوقت.
            $table->index(['certificate_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_events');
    }
};