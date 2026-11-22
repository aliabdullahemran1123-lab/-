<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * يتحقق من صلاحية ملف موثّق ومن إخفاء هوية الطالب؛ النجاح يعرض حالة الصلاحية والرمز فقط.
     * يربط $file محتوى الملف ببصمته، ويمثل $student صاحبه و$registrar مصدر الإصدار.
     */
    public function test_public_verification_confirms_a_verified_file_without_exposing_student_identity(): void
    {
        Storage::fake('local');
        $file = 'certificates/public-check.pdf';
        Storage::disk('local')->put($file, 'verified certificate contents');
        $student = User::factory()->create(['student_number' => '2020-12345']);
        $registrar = User::factory()->create(['role' => 'registrar']);
        $certificate = $this->createCertificate($student, $registrar, [
            'file_path' => $file,
            'file_hash' => hash('sha256', 'verified certificate contents'),
            'status' => 'verified',
        ]);

        $this->get(route('verify.show', ['code' => $certificate->certificate_number]))
            ->assertOk()
            ->assertSee('الشهادة موثّقة وسارية')
            ->assertSee($certificate->certificate_number)
            ->assertDontSee($student->name)
            ->assertDontSee($student->student_number);
    }

    /**
     * يتحقق من رفض الرمز المجهول دون إعلان صلاحية شهادة؛ النجاح يعرض رسالة عدم العثور فقط.
     */
    public function test_public_verification_reports_unknown_codes_without_claiming_validity(): void
    {
        $this->get(route('verify.show', ['code' => 'VX-UNKNOWN']))
            ->assertOk()
            ->assertSee('لم يتم العثور على الشهادة')
            ->assertDontSee('الشهادة موثّقة وسارية');
    }

    /**
     * ينشئ شهادة اختبار ببيانات افتراضية، مع السماح لـ $overrides باستبدالها عند الحاجة.
     * تعيد $student و$registrar ربط الشهادة بصاحبها ومسجلها.
     */
    private function createCertificate(User $student, User $registrar, array $overrides = []): Certificate
    {
        return Certificate::create(array_merge([
            'certificate_number' => 'VX-2026-VERIFY01',
            'user_id' => $student->id,
            'issued_by' => $registrar->id,
            'student_name' => $student->name,
            'student_number' => $student->student_number,
            'student_email' => $student->email,
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الحاسوب وتقنية المعلومات',
            'major' => 'نظم المعلومات',
            'graduation_date' => '2024-06-15',
            'honors' => 'ممتاز',
            'file_path' => 'certificates/private.pdf',
            'file_hash' => str_repeat('a', 64),
            'status' => 'pending_verification',
            'issued_at' => now(),
        ], $overrides));
    }
}