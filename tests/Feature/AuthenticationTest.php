<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * يتحقق من تسجيل الطالب وربط الشهادة المطابقة؛ النجاح ينشئ جلسة وحسابًا ويربط الحدث.
     * يحدد $certificate السجل السابق و$request بيانات التسجيل، ويظل البريد غير موثّق.
     */
    public function test_student_registration_logs_in_immediately_and_links_matching_certificates(): void
    {
        $registrar = User::factory()->create(['role' => 'registrar']);
        $certificate = Certificate::create([
            'certificate_number' => 'VX-2026-PREEXIST01',
            'issued_by' => $registrar->id,
            'student_name' => 'طالب اختبار',
            'student_number' => '2021-12345',
            'student_email' => 'student@example.test',
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الحاسوب وتقنية المعلومات',
            'major' => 'نظم المعلومات',
            'graduation_date' => '2024-06-15',
            'honors' => 'ممتاز',
            'file_path' => 'certificates/student-record.pdf',
            'file_hash' => str_repeat('a', 64),
            'status' => 'pending_verification',
            'issued_at' => now(),
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'طالب اختبار',
            'student_number' => '2021-12345',
            'enrollment_year' => now()->year - 2,
            'email' => 'student@example.test',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'consent' => '1',
        ])
            ->assertRedirect(route('student.index'));

        $this->assertAuthenticated();
        $this->get(route('student.index'))->assertOk();
        $user = User::where('email', 'student@example.test')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'email' => 'student@example.test',
            'student_number' => '2021-12345',
            'role' => 'student',
        ]);
        $this->assertSame($user->id, $certificate->fresh()->user_id);
        $this->assertDatabaseHas('certificate_events', [
            'certificate_id' => $certificate->id,
            'event' => 'linked_to_student',
        ]);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('2021-12345', $user->password));
    }

    /**
     * يتحقق من تسجيل الدخول ثم الخروج؛ ينجح بتوثيق $user بعد الدخول وإعادته لزائر بعد الخروج.
     */
    public function test_student_can_log_in_and_log_out(): void
    {
        $user = User::create([
            'name' => 'طالب اختبار',
            'student_number' => '2021-12345',
            'email' => 'student@example.test',
            'password' => 'password-123',
            'role' => 'student',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password-123',
        ])->assertRedirect(route('student.index'));

        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * يتحقق من تجاهل وجهة لوحة الجامعة المخزنة؛ ينجح بتوجيه الطالب إلى بوابته بعد الدخول.
     * يمثل $student الحساب الذي يجب ألا يصل إلى الوجهة المحفوظة.
     */
    public function test_student_login_ignores_a_stored_university_dashboard_intended_url(): void
    {
        $student = User::create([
            'name' => 'طالب اختبار',
            'student_number' => '2021-65432',
            'email' => 'student-intended@example.test',
            'password' => 'password-123',
            'role' => 'student',
        ]);

        $this->get(route('home'))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $student->email,
            'password' => 'password-123',
        ])->assertRedirect(route('student.index'));
    }

    /**
     * يتحقق من توجيه الطالب المسجل من الصفحة الرئيسية إلى بوابته؛ النجاح هو إعادة التوجيه.
     * يمثل $student الحساب الذي يطلب الصفحة.
     */
    public function test_student_visiting_the_home_page_is_redirected_to_their_portal(): void
    {
        $student = User::create([
            'name' => 'طالب اختبار',
            'student_number' => '2021-54321',
            'email' => 'student-home@example.test',
            'password' => 'password-123',
            'role' => 'student',
        ]);

        $this->actingAs($student)
            ->get(route('home'))
            ->assertRedirect(route('student.index'));
    }

    /**
     * يتحقق من منع الطالب من فتح نموذج إصدار الشهادات؛ النجاح هو استجابة Forbidden.
     * يمثل $student مستخدمًا بلا صلاحية التسجيل.
     */
    public function test_student_cannot_access_certificate_issuance(): void
    {
        $student = User::create([
            'name' => 'طالب اختبار',
            'student_number' => '2021-12345',
            'email' => 'student@example.test',
            'password' => 'password-123',
            'role' => 'student',
        ]);

        $this->actingAs($student)
            ->get(route('certificates.create'))
            ->assertForbidden();
    }

    /**
     * يتحقق من إنشاء الموظف حساب طالب وربطه بشهادة موجودة؛ النجاح يسجل الطالب والحدث المرتبط.
     * يمثل $registrar المنفذ و$certificate السجل المطلوب ربطه.
     */
    public function test_registrar_can_register_a_student_and_link_an_existing_certificate(): void
    {
        $registrar = User::factory()->create(['role' => 'registrar']);
        $certificate = Certificate::create([
            'certificate_number' => 'VX-2026-PRESTAFF01',
            'issued_by' => $registrar->id,
            'student_name' => 'طالب مسجل من الموظف',
            'student_number' => '2022-90001',
            'student_email' => 'staff-student@example.test',
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الحاسوب وتقنية المعلومات',
            'major' => 'نظم المعلومات',
            'graduation_date' => '2025-06-15',
            'honors' => 'ممتاز',
            'file_path' => 'certificates/preexisting.pdf',
            'file_hash' => str_repeat('a', 64),
            'status' => 'pending_verification',
            'issued_at' => now(),
        ]);

        $this->actingAs($registrar)
            ->get(route('students.create'))
            ->assertOk();

        $this->actingAs($registrar)
            ->post(route('students.store'), [
                'name' => 'طالب مسجل من الموظف',
                'student_number' => '2022-90001',
                'enrollment_year' => 2022,
                'email' => 'staff-student@example.test',
                'password' => 'password-123',
                'password_confirmation' => 'password-123',
            ])
            ->assertRedirect(route('students.create'));

        $student = User::where('email', 'staff-student@example.test')->firstOrFail();
        $this->assertSame('student', $student->role);
        $this->assertSame($student->id, $certificate->fresh()->user_id);
        $this->assertDatabaseHas('certificate_events', [
            'certificate_id' => $certificate->id,
            'actor_id' => $registrar->id,
            'event' => 'linked_to_student',
        ]);
        $this->assertTrue(Hash::check('2022-90001', $student->password));
    }

    /**
     * يتحقق من منع الطالب من عرض نموذج تسجيل الموظفين أو الإرسال إليه؛ كلا الطلبين مرفوضان.
     * يمثل $student المستخدم غير المخوّل.
     */
    public function test_student_cannot_access_staff_student_registration(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get(route('students.create'))
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('students.store'), [])
            ->assertForbidden();
    }

    public function test_inactive_employee_cannot_log_in(): void
    {
        $staff = User::factory()->create([
            'role' => 'registrar',
            'is_active' => false,
            'password' => 'correct-password',
        ]);

        $this->post(route('login.store'), [
            'email' => $staff->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
