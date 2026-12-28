<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropUnique(['fabric_transaction_id']);
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->renameColumn('fabric_transaction_id', 'blockchain_transaction_id');
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->unique('blockchain_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropUnique(['blockchain_transaction_id']);
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->renameColumn('blockchain_transaction_id', 'fabric_transaction_id');
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->unique('fabric_transaction_id');
        });
    }
};
