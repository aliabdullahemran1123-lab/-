<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificatePaymentTest extends TestCase
{
    use RefreshDatabase;

    private function createCertificate(User $student): Certificate
    {
        $registrar = User::factory()->create(['role' => 'registrar']);

        return Certificate::create([
            'certificate_number' => 'VX-2026-PAYMENT001',
            'user_id' => $student->id,
            'issued_by' => $registrar->id,
            'student_name' => $student->name,
            'student_number' => $student->student_number,
            'student_email' => $student->email,
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الحاسوب وتقنية المعلومات',
            'major' => 'نظم المعلومات',
            'graduation_date' => '2026-06-15',
            'honors' => 'ممتاز',
            'file_path' => 'certificates/payment.pdf',
            'file_hash' => str_repeat('a', 64),
            'status' => 'verified',
            'issued_at' => now(),
        ]);
    }

    public function test_student_cannot_view_or_download_until_70_percent_is_paid(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('certificates/payment.pdf', '%PDF-demo');
        $student = User::factory()->create([
            'role' => 'student',
            'student_number' => '2026-70001',
        ]);
        $certificate = $this->createCertificate($student);

        $this->actingAs($student)
            ->get(route('certificates.show', $certificate->certificate_number))
            ->assertOk()
            ->assertSee('لا يمكن عرض أو تنزيل هذه الشهادة')
            ->assertDontSee('معاينة بيانات الوثيقة');

        $this->get(route('certificates.download', $certificate->certificate_number))
            ->assertStatus(402);

        $this->post(route('certificates.payment.pay', $certificate->certificate_number), [
            'provider' => 'jeeb',
            'amount' => 700,
        ])->assertRedirect();

        $this->get(route('certificates.show', $certificate->certificate_number))
            ->assertOk()
            ->assertSee('معاينة بيانات الوثيقة');

        $this->get(route('certificates.download', $certificate->certificate_number))
            ->assertOk();

        $this->assertDatabaseHas('certificate_access_events', [
            'certificate_id' => $certificate->id,
            'event' => 'certificate_view_blocked',
        ]);
        $this->assertDatabaseHas('certificate_payment_attempts', [
            'reference' => $certificate->paymentRecord->attempts()->firstOrFail()->reference,
            'status' => 'succeeded',
            'provider' => 'jeeb',
        ]);
    }

    public function test_registrar_can_manually_unlock_certificate_with_reason(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'student_number' => '2026-70002',
        ]);
        $certificate = $this->createCertificate($student);
        $registrar = User::where('role', 'registrar')->firstOrFail();

        $this->actingAs($registrar)
            ->post(route('certificates.payment.unlock', $certificate->certificate_number), [
                'reason' => 'إعفاء أكاديمي موثق',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('certificate_payment_records', [
            'certificate_id' => $certificate->id,
            'status' => 'manual_unlocked',
            'manual_unlock_reason' => 'إعفاء أكاديمي موثق',
        ]);

        $this->actingAs($student)
            ->get(route('certificates.show', $certificate->certificate_number))
            ->assertOk()
            ->assertSee('معاينة بيانات الوثيقة');
    }

    public function test_university_can_change_default_percentage_and_fee(): void
    {
        $registrar = User::factory()->create(['role' => 'registrar']);

        $this->actingAs($registrar)
            ->post(route('payments.settings.update'), [
                'default_certificate_fee' => 2500,
                'required_percentage' => 80,
                'manual_unlock_enabled' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('university_payment_settings', [
            'default_certificate_fee' => 2500,
            'required_percentage' => 80,
            'manual_unlock_enabled' => 1,
        ]);
    }
}
