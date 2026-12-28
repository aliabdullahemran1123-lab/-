<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentListTest extends TestCase
{
    use RefreshDatabase;

    public function test_ui_students_are_seeded_as_demo_accounts(): void
    {
        Storage::fake('local');
        $this->app->detectEnvironment(fn (): string => 'local');

        $this->seed(DemoAccountsSeeder::class);

        $this->assertDatabaseHas('users', [
            'name' => 'نورة عبدالسلام',
            'student_number' => '2021-10428',
            'email' => 'noura@msu.edu.ye',
            'enrollment_year' => 2021,
        ]);
        $this->assertDatabaseHas('users', [
            'name' => 'عمر يحيى',
            'student_number' => '2020-08731',
        ]);
        $this->assertDatabaseHas('users', [
            'name' => 'سارة محمد',
            'student_number' => '2022-11506',
        ]);
        foreach ([
            ['أبرار محمد يحيى البرطي', '2026-10429', 'abrar@msu.edu.ye'],
            ['أمة العزيز رشاد اليوسفي', '2026-10430', 'umati@msu.edu.ye'],
            ['زولاء محمد منصور الصراري', '2026-10431', 'zulah@msu.edu.ye'],
            ['مرام عبدالله مكرد القباطي', '2026-10432', 'maram@msu.edu.ye'],
        ] as [$name, $studentNumber, $email]) {
            $this->assertDatabaseHas('users', [
                'name' => $name,
                'student_number' => $studentNumber,
                'enrollment_year' => 2026,
                'email' => $email,
            ]);
        }
    }

    public function test_registrar_can_open_student_list_and_add_student_page(): void
    {
        $registrar = User::factory()->create(['role' => 'registrar']);
        $student = User::factory()->create([
            'name' => 'ليث الطالب',
            'student_number' => '2026-88001',
            'email' => 'laith@student.test',
            'enrollment_year' => 2026,
            'role' => 'student',
        ]);

        $this->actingAs($registrar)
            ->get(route('students.index'))
            ->assertOk()
            ->assertSee('قائمة الطلاب')
            ->assertSee('ليث الطالب')
            ->assertSee('2026-88001')
            ->assertSee('laith@student.test')
            ->assertSee(route('students.create'), false);

        $this->get(route('students.create'))
            ->assertOk()
            ->assertSee('عرض جميع الطلاب');

        $this->get(route('certificates.create', ['student_id' => $student->id]))
            ->assertOk()
            ->assertSee('ليث الطالب');
    }

    public function test_student_cannot_open_university_student_list(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get(route('students.index'))
            ->assertForbidden();
    }
}
