<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_lists_qualification_and_major_filter_options_from_recent_certificates(): void
    {
        $registrar = User::factory()->create(['role' => 'registrar']);
        foreach ([
            ['VX-2026-DASHBOARD01', 'بكالوريوس', 'نظم المعلومات'],
            ['VX-2026-DASHBOARD02', 'ماجستير', 'الأمن السيبراني'],
        ] as [$number, $degree, $major]) {
            Certificate::create([
                'certificate_number' => $number,
                'issued_by' => $registrar->id,
                'student_name' => 'طالب لوحة التحكم',
                'student_number' => '2024-12345',
                'student_email' => 'dashboard@student.test',
                'degree' => $degree,
                'faculty' => 'كلية الحاسوب وتقنية المعلومات',
                'major' => $major,
                'graduation_date' => '2025-06-15',
                'honors' => 'ممتاز',
                'file_path' => 'certificates/'.$number.'.pdf',
                'file_hash' => str_repeat('a', 64),
                'status' => 'pending_verification',
                'issued_at' => now(),
            ]);
        }

        $this->actingAs($registrar)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('تصفية حسب المؤهل')
            ->assertSee('تصفية حسب التخصص')
            ->assertSee('<option value="بكالوريوس">بكالوريوس</option>', false)
            ->assertSee('<option value="ماجستير">ماجستير</option>', false)
            ->assertSee('<option value="نظم المعلومات">نظم المعلومات</option>', false)
            ->assertSee('<option value="الأمن السيبراني">الأمن السيبراني</option>', false);
    }
}
