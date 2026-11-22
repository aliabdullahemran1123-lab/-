<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CertificateIssuanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * يتحقق من الإصدار عبر اختيار طالب مسجل؛ النجاح يربط الشهادة ببيانات $student.
     * يمثل $registrar مصدر الإصدار؛ يفشل الاختبار إذا لم ترتد النتيجة إلى الشهادة أو لم ترتبط به.
     */
    public function test_registrar_must_issue_from_a_registered_student_selection(): void
    {
        Storage::fake('local');

        $student = User::factory()->create([
            'name' => 'طالب مختار',
            'student_number' => '2023-77777',
            'email' => 'selected@student.test',
            'role' => 'student',
        ]);
        $registrar = User::factory()->create(['role' => 'registrar']);

        $this->actingAs($registrar)
            ->get(route('certificates.create'))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee($student->student_number);

        $response = $this->actingAs($registrar)->post(route('certificates.store'), [
            'student_id' => $student->id,
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الحاسوب وتقنية المعلومات',
            'major' => 'نظم المعلومات',
            'gpa' => '3.75',
            'graduation_date' => '2025-06-15',
            'honors' => 'ممتاز',
        ]);

        $certificate = Certificate::firstOrFail();
        $response->assertRedirect(route('certificates.show', $certificate->certificate_number));
        $this->assertSame($student->id, $certificate->user_id);
        $this->assertSame($student->name, $certificate->student_name);
        $this->assertSame($student->student_number, $certificate->student_number);
        $this->assertSame($student->email, $certificate->student_email);
    }

    /**
     * يتحقق من إصدار ملف PDF وعرضه للطالب دون توثيق البريد؛ النجاح يحفظ الملف والبصمة والحدث.
     * يربط $student الشهادة بحسابها، ويمثل $registrar منفذ الإصدار و$response نتيجته.
     */
    public function test_registrar_can_issue_a_pdf_and_the_registered_student_can_view_it_without_email_verification(): void
    {
        Storage::fake('local');

        $student = User::factory()->create([
            'name' => 'طالب موثق',
            'student_number' => '2021-55555',
            'email' => 'student@example.test',
            'role' => 'student',
        ]);
        $registrar = User::factory()->create(['role' => 'registrar']);

        $response = $this->actingAs($registrar)->post(route('certificates.store'), [
            'student_name' => $student->name,
            'student_number' => $student->student_number,
            'student_email' => $student->email,
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الحاسوب وتقنية المعلومات',
            'major' => 'نظم المعلومات',
            'gpa' => '3.50',
            'graduation_date' => '2024-06-15',
            'honors' => 'ممتاز',
            'certificate_file' => UploadedFile::fake()->create('degree.pdf', 20, 'application/pdf'),
        ]);

        $certificate = Certificate::firstOrFail();
        $response->assertRedirect(route('certificates.show', $certificate->certificate_number));
        $this->assertSame($student->id, $certificate->user_id);
        $this->assertSame('pending_verification', $certificate->status);
        $this->assertDatabaseHas('certificate_events', [
            'certificate_id' => $certificate->id,
            'actor_id' => $registrar->id,
            'event' => 'issued',
        ]);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $certificate->file_hash);
        Storage::disk('local')->assertExists($certificate->file_path);
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($certificate->file_path));
        $this->assertNotNull($certificate->source_file_path);

        $this->actingAs($student)
            ->get(route('student.index'))
            ->assertOk()
            ->assertSee($certificate->certificate_number)
            ->assertSee('نظم المعلومات');

        $this->get(route('certificates.download', $certificate->certificate_number))
            ->assertOk();

        $detailPage = $this->get(route('certificates.show', $certificate->certificate_number));
        $detailPage->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('viewBox="0 0 256 256"', false)
            ->assertSee($certificate->certificate_number);
    }

    /**
     * يتحقق من عزل الشهادة الخاصة؛ يفشل وصول $otherStudent المحاولة بينما تظل مملوكة لـ $owner.
     * يمثل $registrar الموظف الذي أنشأ الشهادة.
     */
    public function test_student_cannot_view_a_certificate_linked_to_another_account(): void
    {
        $owner = User::factory()->create(['student_number' => '2020-11111']);
        $otherStudent = User::factory()->create(['student_number' => '2020-22222']);
        $registrar = User::factory()->create(['role' => 'registrar']);

        $certificate = Certificate::create([
            'certificate_number' => 'VX-2026-TEST0001',
            'user_id' => $owner->id,
            'issued_by' => $registrar->id,
            'student_name' => $owner->name,
            'student_number' => $owner->student_number,
            'student_email' => $owner->email,
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الاختبار',
            'major' => 'نظم المعلومات',
            'graduation_date' => '2024-06-15',
            'honors' => 'جيد جدًا',
            'file_path' => 'certificates/private.pdf',
            'file_hash' => str_repeat('a', 64),
            'status' => 'pending_verification',
            'issued_at' => now(),
        ]);

        $this->actingAs($otherStudent)
            ->get(route('certificates.show', $certificate->certificate_number))
            ->assertForbidden();
    }

    /**
     * يتحقق من إتاحة شهادة الطالب لصاحبها دون توثيق البريد؛ عرض التفاصيل والتنزيل ينجحان.
     * يربط $certificate بـ $student، بينما يوفر التخزين الوهمي ملفها الخاص.
     */
    public function test_student_can_open_their_private_certificate_without_email_verification(): void
    {
        $student = User::factory()->create(['student_number' => '2020-33333']);
        $registrar = User::factory()->create(['role' => 'registrar']);
        Storage::fake('local');
        Storage::disk('local')->put('certificates/private.pdf', '%PDF-demo');
        $certificate = Certificate::create([
            'certificate_number' => 'VX-2026-UNVERIFIED1',
            'user_id' => $student->id,
            'issued_by' => $registrar->id,
            'student_name' => $student->name,
            'student_number' => $student->student_number,
            'student_email' => $student->email,
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الاختبار',
            'major' => 'نظم المعلومات',
            'graduation_date' => '2024-06-15',
            'honors' => 'جيد جدًا',
            'file_path' => 'certificates/private.pdf',
            'file_hash' => str_repeat('a', 64),
            'status' => 'pending_verification',
            'issued_at' => now(),
        ]);

        $this->assertSame('student', $student->fresh()->role);
        $this->assertSame($student->id, $certificate->user_id);

        $this->actingAs($student)
            ->get(route('certificates.show', $certificate->certificate_number))
            ->assertOk();

        $this->get(route('certificates.download', $certificate->certificate_number))
            ->assertOk();
    }

    /**
     * يتحقق من عدم اعتماد الشهادة عند اختلاف بصمة أو معرّف خدمة Fabric؛ تظل بانتظار التحقق.
     * تحاكي Http::fake استجابة غير مطابقة، و$certificate هو السجل الناتج.
     */
    public function test_certificate_is_not_verified_when_fabric_returns_a_mismatched_hash_or_id(): void
    {
        Storage::fake('local');
        config([
            'services.fabric.endpoint' => 'https://fabric-gateway.example.test/api',
            'services.fabric.token' => 'test-gateway-token',
        ]);
        $registrar = User::factory()->create(['role' => 'registrar']);
        Http::fake([
            'fabric-gateway.example.test/api/certificates' => Http::response([
                'status' => 'committed',
                'transaction_id' => 'tx-test-001',
                'certificate_number' => 'VX-'.now()->format('Y').'-*',
                'file_hash' => str_repeat('0', 64),
            ], 201),
        ]);

        $this->actingAs($registrar)->post(route('certificates.store'), [
            'student_name' => 'طالب اختبار',
            'student_number' => '2024-11111',
            'student_email' => 'unregistered@example.test',
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الحاسوب وتقنية المعلومات',
            'major' => 'نظم المعلومات',
            'graduation_date' => '2024-06-15',
            'honors' => 'ممتاز',
        ]);

        $certificate = Certificate::firstOrFail();
        Http::assertSent(fn ($request) => $request->url() === 'https://fabric-gateway.example.test/api/certificates'
            && $request['certificate_number'] === $certificate->certificate_number
            && $request['file_hash'] === $certificate->file_hash);
        $this->assertSame('pending_verification', $certificate->fresh()->status);
        $this->assertNull($certificate->fresh()->fabric_transaction_id);
    }

    /**
     * يتحقق من اعتماد الشهادة عند تطابق استجابة Fabric؛ النجاح يحفظ الحالة ومعرّف المعاملة.
     * تستجيب Http::fake بقيم الطلب، و$certificate هو السجل الذي يجري فحصه.
     */
    public function test_matching_fabric_commit_marks_certificate_verified_and_records_transaction(): void
    {
        Storage::fake('local');
        config([
            'services.fabric.endpoint' => 'https://fabric-gateway.example.test/api',
            'services.fabric.token' => 'test-gateway-token',
        ]);
        Http::fake(fn (ClientRequest $request) => Http::response([
            'status' => 'committed',
            'transaction_id' => 'tx-committed-001',
            'certificate_number' => $request['certificate_number'],
            'file_hash' => $request['file_hash'],
        ], 201));
        $registrar = User::factory()->create(['role' => 'registrar']);

        $this->actingAs($registrar)->post(route('certificates.store'), [
            'student_name' => 'طالب اختبار',
            'student_number' => '2024-22222',
            'student_email' => 'second@example.test',
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الحاسوب وتقنية المعلومات',
            'major' => 'هندسة البرمجيات',
            'graduation_date' => '2024-06-15',
            'honors' => 'جيد جدًا',
        ]);

        $certificate = Certificate::firstOrFail();
        $this->assertSame('verified', $certificate->status);
        $this->assertSame('tx-committed-001', $certificate->fabric_transaction_id);
        $this->assertDatabaseHas('certificate_events', [
            'certificate_id' => $certificate->id,
            'event' => 'anchored_to_fabric',
        ]);
    }

    /**
     * يتحقق من إعادة المحاولة عند غياب إعداد Fabric؛ الفشل لا يغيّر حالة الانتظار ويسجل الحدث.
     * يمثل $certificate الشهادة و$registrar منفذ إعادة المحاولة.
     */
    public function test_registrar_can_retry_fabric_anchor_without_falsely_changing_pending_status(): void
    {
        config([
            'services.fabric.endpoint' => null,
            'services.fabric.token' => null,
        ]);
        $registrar = User::factory()->create(['role' => 'registrar']);
        $certificate = Certificate::create([
            'certificate_number' => 'VX-2026-RETRY0001',
            'issued_by' => $registrar->id,
            'student_name' => 'طالب اختبار',
            'student_number' => '2024-33333',
            'student_email' => 'retry@example.test',
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الحاسوب وتقنية المعلومات',
            'major' => 'نظم المعلومات',
            'graduation_date' => '2024-06-15',
            'honors' => 'جيد',
            'file_path' => 'certificates/retry.pdf',
            'file_hash' => str_repeat('b', 64),
            'status' => 'pending_verification',
            'issued_at' => now(),
        ]);

        $this->actingAs($registrar)
            ->post(route('certificates.anchor', $certificate->certificate_number))
            ->assertRedirect();

        $this->assertSame('pending_verification', $certificate->fresh()->status);
        $this->assertDatabaseHas('certificate_events', [
            'certificate_id' => $certificate->id,
            'event' => 'anchoring_retry_failed',
        ]);
    }
}