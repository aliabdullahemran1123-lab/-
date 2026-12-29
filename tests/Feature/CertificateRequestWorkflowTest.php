<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\CertificateRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_submit_required_documents_and_track_request_in_their_account(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($student)->post(route('certificate-requests.store'), $this->requestData());

        $request = CertificateRequest::firstOrFail();
        $response->assertRedirect(route('certificate-requests.show', $request));
        $this->assertSame($student->id, $request->student_id);
        $this->assertCount(2, $request->documents);
        foreach ($request->documents as $document) {
            Storage::disk('local')->assertExists($document->path);
        }

        $this->get(route('student.index'))
            ->assertOk()
            ->assertSee($request->request_number)
            ->assertSee($request->statusLabel());
    }

    public function test_registrar_can_submit_a_request_for_an_existing_student(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'student']);
        $registrar = User::factory()->create(['role' => 'registrar']);

        $this->actingAs($registrar)
            ->get(route('certificate-requests.create'))
            ->assertOk()
            ->assertSee($student->name);

        $response = $this->post(route('certificate-requests.store'), [
            ...$this->requestData(),
            'student_id' => $student->id,
        ]);

        $request = CertificateRequest::firstOrFail();
        $response->assertRedirect(route('certificate-requests.show', $request));
        $this->assertSame($student->id, $request->student_id);
        $this->assertSame($registrar->id, $request->submitted_by);

        $this->actingAs($student)
            ->get(route('certificate-requests.show', $request))
            ->assertOk()
            ->assertSee('استلم النظام الطلب المقدم نيابةً عن الطالب.');
    }

    public function test_request_documents_and_internal_notes_are_not_visible_to_other_students(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $request = $this->submitRequest($owner);
        $document = $request->documents()->firstOrFail();
        $request->events()->create([
            'actor_id' => User::factory()->create(['role' => 'registrar'])->id,
            'event' => 'staff_note',
            'visibility' => 'internal',
            'message' => 'ملاحظة داخلية لا تظهر للطالب',
        ]);

        $this->actingAs($otherStudent)
            ->get(route('certificate-requests.show', $request))
            ->assertForbidden();
        $this->get(route('certificate-requests.documents.download', $document))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('certificate-requests.show', $request))
            ->assertOk()
            ->assertDontSee('ملاحظة داخلية لا تظهر للطالب');
    }

    public function test_reviewer_can_request_information_and_student_response_returns_request_to_review(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'student']);
        $reviewer = User::factory()->create(['role' => 'registrar']);
        $request = $this->submitRequest($student);

        $this->actingAs($reviewer)
            ->post(route('certificate-requests.assign', $request))
            ->assertRedirect();
        $request->refresh();
        $this->assertSame($reviewer->id, $request->assigned_to);
        $this->assertSame(CertificateRequest::STATUS_UNDER_REVIEW, $request->status);

        $this->post(route('certificate-requests.status', $request), [
            'status' => CertificateRequest::STATUS_NEEDS_INFORMATION,
            'message' => 'يرجى إرفاق نسخة أوضح من الشهادة.',
        ])->assertRedirect();
        $request->refresh();
        $this->assertSame(CertificateRequest::STATUS_NEEDS_INFORMATION, $request->status);
        $this->get(route('certificate-requests.show', $request))
            ->assertOk()
            ->assertSee('يرجى إرفاق نسخة أوضح من الشهادة.');

        $this->actingAs($student)
            ->post(route('certificate-requests.notes', $request), [
                'message' => 'تم إرفاق النسخة المطلوبة.',
                'response_file' => UploadedFile::fake()->create('clear-certificate.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();
        $this->assertSame(CertificateRequest::STATUS_UNDER_REVIEW, $request->fresh()->status);
        $this->assertDatabaseHas('certificate_request_events', [
            'certificate_request_id' => $request->id,
            'event' => 'student_response',
            'message' => "تم إرفاق النسخة المطلوبة.\nالمرفق: clear-certificate.pdf",
        ]);
        $responseDocument = $request->documents()->where('original_name', 'clear-certificate.pdf')->firstOrFail();
        $this->assertSame('supporting', $responseDocument->document_type);
        Storage::disk('local')->assertExists($responseDocument->path);
    }

    public function test_staff_can_issue_a_pdf_after_approval_and_link_it_to_the_student_request(): void
    {
        Storage::fake('local');
        config([
            'services.evm.endpoint' => null,
            'services.evm.token' => null,
        ]);
        $student = User::factory()->create([
            'role' => 'student',
            'student_number' => '2025-ISSUE-001',
        ]);
        $reviewer = User::factory()->create(['role' => 'registrar']);
        $request = $this->submitRequest($student);
        $request->update([
            'assigned_to' => $reviewer->id,
            'status' => CertificateRequest::STATUS_APPROVED,
        ]);

        $this->actingAs($reviewer)
            ->post(route('certificate-requests.issue', $request))
            ->assertRedirect();

        $request->refresh();
        $certificate = Certificate::findOrFail($request->certificate_id);
        $this->assertSame(CertificateRequest::STATUS_ISSUED, $request->status);
        $this->assertSame($student->id, $certificate->user_id);
        Storage::disk('local')->assertExists($certificate->file_path);
        $this->assertSame($request->id, $certificate->request->id);
        $this->assertDatabaseHas('certificate_request_events', [
            'certificate_request_id' => $request->id,
            'event' => 'certificate_issued',
            'visibility' => 'student',
        ]);
    }

    private function submitRequest(User $student): CertificateRequest
    {
        $response = $this->actingAs($student)->post(route('certificate-requests.store'), $this->requestData());
        $response->assertRedirect();

        return CertificateRequest::with('documents')->firstOrFail();
    }

    private function requestData(): array
    {
        return [
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الحاسوب وتقنية المعلومات',
            'major' => 'نظم المعلومات',
            'gpa' => '3.75',
            'graduation_date' => '2025-06-15',
            'honors' => 'ممتاز',
            'certificate_file' => UploadedFile::fake()->create('certificate.pdf', 20, 'application/pdf'),
            'transcript_file' => UploadedFile::fake()->create('transcript.pdf', 20, 'application/pdf'),
        ];
    }
}
