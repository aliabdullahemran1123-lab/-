<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // يشغّل بيانات العرض محليًا، ثم يهيئ مسؤول التسجيل إن ضُبطت بياناته.
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->environment('local')
            || (app()->environment('production') && config('app.seed_demo_data'))) {
            $this->call(DemoAccountsSeeder::class);
        }

        $this->call(RegistrarUserSeeder::class);
    }
}
