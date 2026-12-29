<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductionDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_is_not_seeded_in_production_by_default(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config()->set('app.seed_demo_data', false);

        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);

        $this->assertDatabaseMissing('users', ['email' => 'noura@msu.edu.ye']);
    }

    public function test_demo_data_can_be_seeded_in_production_with_explicit_opt_in(): void
    {
        Storage::fake('local');
        $this->app->detectEnvironment(fn (): string => 'production');
        config()->set('app.seed_demo_data', true);

        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);

        $this->assertDatabaseHas('users', ['email' => 'noura@msu.edu.ye']);
        $this->assertDatabaseHas('certificates', ['certificate_number' => 'VX-2026-DEMO0001']);
        $this->assertDatabaseHas('users', [
            'email' => 'registrar@verixa.test',
            'name' => 'عادل الحاج',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'admin@verixa.test',
            'role' => 'registrar',
            'is_active' => false,
        ]);
    }
}
