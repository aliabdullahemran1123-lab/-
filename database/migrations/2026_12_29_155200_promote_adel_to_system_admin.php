<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('email', 'registrar@verixa.test')
            ->update([
                'role' => 'admin',
                'staff_permissions' => null,
                'is_active' => true,
                'updated_at' => now(),
            ]);

        DB::table('users')
            ->where('email', 'admin@verixa.test')
            ->update([
                'name' => 'مدير النظام السابق',
                'role' => 'registrar',
                'staff_permissions' => '[]',
                'is_active' => false,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('users')
            ->where('email', 'registrar@verixa.test')
            ->update([
                'role' => 'registrar',
                'staff_permissions' => null,
                'updated_at' => now(),
            ]);

        DB::table('users')
            ->where('email', 'admin@verixa.test')
            ->update([
                'name' => 'مدير النظام',
                'role' => 'admin',
                'staff_permissions' => null,
                'is_active' => true,
                'updated_at' => now(),
            ]);
    }
};
