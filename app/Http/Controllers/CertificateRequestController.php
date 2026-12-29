<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\CertificateRequest;
use App\Models\CertificateRequestDocument;
use App\Models\User;
use App\Services\CertificateDocumentService;
use App\Services\LocalEvmCertificateAnchor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class CertificateRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = CertificateRequest::query()
            ->with(['student', 'assignee'])
            ->latest();

        if ($user->role === 'student') {
            $requests = $query->where('student_id', $user->id)->paginate(15)->withQueryString();

            return view('certificate-requests.student-index', compact('requests'));
        }

        $this->authorizeStaff($user);

        $status = $request->query('status');
        if (! is_string($status) || ! in_array($status, [
            CertificateRequest::STATUS_SUBMITTED,
            CertificateRequest::STATUS_UNDER_REVIEW,
            CertificateRequest::STATUS_NEEDS_INFORMATION,
            CertificateRequest::STATUS_APPROVED,
            CertificateRequest::STATUS_REJECTED,
            CertificateRequest::STATUS_ISSUED,
        ], true)) {
            $status = null;
        }
        if ($status !== null) {
            $query->where('status', $status);
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('request_number', 'like', "%{$search}%")
                    ->orWhereHas('student', function (Builder $studentQuery) use ($search): void {
                        $studentQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('student_number', 'like', "%{$search}%");
                    });
            });
        }

        $requests = $query->paginate(20)->withQueryString();

        return view('certificate-requests.staff-index', compact('requests', 'status', 'search'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $students = collect();
        if ($user->role === 'student') {
            $student = $user;
        } else {
            $this->authorizeStaff($user);
            $students = User::query()->where('role', 'student')->orderBy('name')->get([
                'id', 'name', 'student_number', 'email',
            ]);
            $student = null;
        }

        return view('certificate-requests.create', compact('student', 'students'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isStudent = $user->role === 'student';
        if (! $isStudent) {
            $this->authorizeStaff($user);
        }

        $data = $request->validate([
            'student_id' => [$isStudent ? 'nullable' : 'required', 'integer', Rule::exists('users', 'id')->where('role', 'student')],
            'degree' => ['required', 'string', 'max:100'],
            'faculty' => ['required', 'string', 'max:150'],
            'major' => ['required', 'string', 'max:150'],
            'gpa' => ['nullable', 'numeric', 'between:0,4'],
            'graduation_date' => ['required', 'date', 'before_or_equal:today'],
            'honors' => ['required', Rule::in(['ممتاز', 'جيد جدًا', 'جيد', 'مقبول'])],
            'certificate_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'transcript_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'supporting_files' => ['nullable', 'array', 'max:5'],
            'supporting_files.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'student_id.required' => 'اختر الطالب المرتبط بهذا الطلب.',
            'degree.required' => 'الدرجة العلمية مطلوبة.',
            'faculty.required' => 'الكلية مطلوبة.',
            'major.required' => 'التخصص مطلوب.',
            'graduation_date.before_or_equal' => 'تاريخ التخرج يجب أن يكون اليوم أو قبله.',
            'certificate_file.required' => 'ارفق صورة الشهادة أو ملفها.',
            'transcript_file.required' => 'ارفق كشف الدرجات.',
            '*.mimes' => 'يسمح بملفات PDF أو الصور بصيغة JPG وPNG فقط.',
            '*.max' => 'يجب ألا يتجاوز حجم كل ملف 10 ميغابايت.',
        ]);

        $student = $isStudent
            ? $user
            : User::query()->where('role', 'student')->findOrFail($data['student_id']);

        $uploads = [
            ['type' => 'certificate', 'file' => $data['certificate_file']],
            ['type' => 'transcript', 'file' => $data['transcript_file']],
        ];
        foreach ($data['supporting_files'] ?? [] as $file) {
            $uploads[] = ['type' => 'supporting', 'file' => $file];
        }

        $storedPaths = [];
        $committed = false;
        try {
            $record = DB::transaction(function () use ($data, $isStudent, $request, $student, $uploads, &$storedPaths): CertificateRequest {
                $record = CertificateRequest::create([
                    'request_number' => 'VXR-'.now()->format('Y').'-'.Str::upper(Str::random(10)),
                    'student_id' => $student->id,
                    'submitted_by' => $request->user()->id,
                    'assigned_to' => null,
                    'degree' => $data['degree'],
                    'faculty' => $data['faculty'],
                    'major' => $data['major'],
                    'gpa' => $data['gpa'] ?? null,
                    'graduation_date' => $data['graduation_date'],
                    'honors' => $data['honors'],
                    'status' => CertificateRequest::STATUS_SUBMITTED,
                ]);

                foreach ($uploads as $upload) {
                    $file = $upload['file'];
                    $path = $file->store('certificate-requests/'.$record->request_number, 'local');
                    if (! is_string($path)) {
                        throw new RuntimeException('تعذر حفظ أحد مرفقات طلب التوثيق.');
                    }
                    $storedPaths[] = $path;

                    $sha256 = hash_file('sha256', $file->getRealPath());
                    if (! is_string($sha256)) {
                        throw new RuntimeException('تعذر حساب بصمة أحد مرفقات طلب التوثيق.');
                    }

                    $originalName = str_replace('\\', '/', $file->getClientOriginalName());
                    $record->documents()->create([
                        'uploaded_by' => $request->user()->id,
                        'document_type' => $upload['type'],
                        'original_name' => basename($originalName),
                        'path' => $path,
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => $file->getSize(),
                        'sha256' => $sha256,
                    ]);
                }

                $record->events()->create([
                    'actor_id' => $request->user()->id,
                    'event' => 'submitted',
                    'to_status' => CertificateRequest::STATUS_SUBMITTED,
                    'visibility' => 'student',
                    'message' => $isStudent
                        ? 'تم استلام طلبك وإضافته إلى قائمة المراجعة.'
                        : 'استلم النظام الطلب المقدم نيابةً عن الطالب.',
                ]);

                return $record;
            });
            $committed = true;
        } finally {
            if (! $committed && $storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }
        }

        return redirect()->route('certificate-requests.show', $record)
            ->with('status', 'تم استلام طلب التوثيق ومرفقاته بنجاح.');
    }

    public function show(CertificateRequest $certificateRequest, Request $request): View
    {
        $user = $request->user();
        $this->authorizeView($certificateRequest, $user);

        $certificateRequest->load([
            'student',
            'submitter',
            'assignee',
            'certificate',
            'documents' => fn ($query) => $query->latest('created_at'),
        ]);

        $events = $certificateRequest->events()
            ->with('actor')
            ->when($user->role === 'student', fn ($query) => $query->where('visibility', 'student'))
            ->latest('created_at')
            ->get();

        $allowedTransitions = $user->role === 'student' ? [] : $this->allowedTransitions($certificateRequest);
        $reviewers = $user->role === 'admin'
            ? User::query()->where('role', 'admin')->where('is_active', true)->orderBy('name')->get(['id', 'name'])->merge(
                User::query()->where('role', 'registrar')->orderBy('name')->get(['id', 'name'])
                    ->filter(fn (User $reviewer): bool => $reviewer->can('manage-certificate-requests'))
            )
            : collect();

        return view('certificate-requests.show', compact('certificateRequest', 'events', 'allowedTransitions', 'reviewers'));
    }

    public function download(CertificateRequestDocument $document, Request $request)
    {
        $record = $document->certificateRequest;
        $this->authorizeView($record, $request->user());

        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
        ]);
    }

    public function assign(CertificateRequest $certificateRequest, Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeStaff($user);
        $data = $request->validate([
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', ['registrar', 'admin'])],
        ]);
        $assigneeId = $user->role === 'admin'
            ? ($data['assigned_to'] ?? null)
            : $user->id;
        if ($assigneeId !== null) {
            $assignee = User::findOrFail($assigneeId);
            abort_unless($assignee->can('manage-certificate-requests'), 422, 'المراجع المحدد لا يملك صلاحية إدارة طلبات التوثيق.');
        }

        DB::transaction(function () use ($certificateRequest, $assigneeId, $user): void {
            $record = CertificateRequest::query()->lockForUpdate()->findOrFail($certificateRequest->id);
            abort_unless(
                $user->role === 'admin'
                    || $record->assigned_to === null
                    || (int) $record->assigned_to === (int) $user->id,
                403
            );
            $fromStatus = $record->status;
            $toStatus = $fromStatus === CertificateRequest::STATUS_SUBMITTED
                ? CertificateRequest::STATUS_UNDER_REVIEW
                : $fromStatus;
            $record->update([
                'assigned_to' => $assigneeId,
                'status' => $toStatus,
            ]);
            $record->load('assignee');
            $record->events()->create([
                'actor_id' => $user->id,
                'event' => 'assigned',
                'from_status' => $fromStatus === $toStatus ? null : $fromStatus,
                'to_status' => $fromStatus === $toStatus ? null : $toStatus,
                'visibility' => 'internal',
                'message' => $assigneeId === null
                    ? 'تم إلغاء إسناد الطلب.'
                    : 'تم إسناد الطلب إلى '.$record->assignee?->name,
            ]);
        });

        return back()->with('status', 'تم تحديث إسناد الطلب.');
    }

    public function updateStatus(CertificateRequest $certificateRequest, Request $request): RedirectResponse
    {
        $this->authorizeReview($certificateRequest, $request->user());
        $data = $request->validate([
            'status' => ['required', Rule::in(CertificateRequest::STAFF_STATUSES)],
            'message' => ['required_if:status,needs_information', 'nullable', 'string', 'max:2000'],
            'visible_to_student' => ['nullable', 'boolean'],
        ]);

        $toStatus = $data['status'];
        DB::transaction(function () use ($certificateRequest, $request, $data, $toStatus): void {
            $record = CertificateRequest::query()->lockForUpdate()->findOrFail($certificateRequest->id);
            abort_unless(
                $request->user()->role === 'admin' || (int) $record->assigned_to === (int) $request->user()->id,
                403,
                'يجب إسناد الطلب إلى حسابك قبل مراجعته.'
            );
            abort_unless(in_array($toStatus, $this->allowedTransitions($record), true), 422, 'لا يمكن الانتقال إلى هذه الحالة من الحالة الحالية.');
            $fromStatus = $record->status;
            $record->update(['status' => $toStatus]);
            $visible = $toStatus === CertificateRequest::STATUS_NEEDS_INFORMATION
                || $request->boolean('visible_to_student');
            $record->events()->create([
                'actor_id' => $request->user()->id,
                'event' => 'status_changed',
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'visibility' => $visible ? 'student' : 'internal',
                'message' => $data['message'] ?? null,
            ]);
        });

        return back()->with('status', 'تم تحديث حالة الطلب.');
    }

    public function addNote(CertificateRequest $certificateRequest, Request $request): RedirectResponse
    {
        $user = $request->user();
        $isStudent = $user->role === 'student';
        if ($isStudent) {
            $this->authorizeView($certificateRequest, $user);
            abort_unless($certificateRequest->status === CertificateRequest::STATUS_NEEDS_INFORMATION, 403);
        } else {
            $this->authorizeReview($certificateRequest, $user);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'visibility' => [$isStudent ? 'nullable' : 'required', Rule::in(['internal', 'student'])],
            'response_file' => [$isStudent ? 'nullable' : 'prohibited', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $fromStatus = $certificateRequest->status;
        $toStatus = $isStudent ? CertificateRequest::STATUS_UNDER_REVIEW : $fromStatus;
        $storedPath = null;
        $committed = false;
        try {
            DB::transaction(function () use (
                $certificateRequest,
                $request,
                $data,
                $isStudent,
                $fromStatus,
                $toStatus,
                &$storedPath
            ): void {
                $record = CertificateRequest::query()->lockForUpdate()->findOrFail($certificateRequest->id);
                if ($isStudent) {
                    abort_unless($record->status === CertificateRequest::STATUS_NEEDS_INFORMATION, 409);
                    $record->update(['status' => $toStatus]);
                } else {
                    abort_unless(
                        $request->user()->role === 'admin' || (int) $record->assigned_to === (int) $request->user()->id,
                        403,
                        'يجب إسناد الطلب إلى حسابك قبل مراجعته.'
                    );
                }

                $message = $data['message'];
                if ($isStudent && isset($data['response_file'])) {
                    $file = $data['response_file'];
                    $storedPath = $file->store('certificate-requests/'.$record->request_number, 'local');
                    if (! is_string($storedPath)) {
                        throw new RuntimeException('تعذر حفظ الملف المرفق مع رد الطالب.');
                    }

                    $sha256 = hash_file('sha256', $file->getRealPath());
                    if (! is_string($sha256)) {
                        throw new RuntimeException('تعذر حساب بصمة الملف المرفق مع رد الطالب.');
                    }

                    $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                    $record->documents()->create([
                        'uploaded_by' => $request->user()->id,
                        'document_type' => 'supporting',
                        'original_name' => $originalName,
                        'path' => $storedPath,
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => $file->getSize(),
                        'sha256' => $sha256,
                    ]);
                    $message .= "\nالمرفق: ".$originalName;
                }

                $record->events()->create([
                    'actor_id' => $request->user()->id,
                    'event' => $isStudent ? 'student_response' : 'staff_note',
                    'from_status' => $isStudent ? $fromStatus : null,
                    'to_status' => $isStudent ? $toStatus : null,
                    'visibility' => $isStudent ? 'student' : $data['visibility'],
                    'message' => $message,
                ]);
            });
            $committed = true;
        } finally {
            if (! $committed && is_string($storedPath)) {
                Storage::disk('local')->delete($storedPath);
            }
        }

        return back()->with('status', $isStudent
            ? 'تم إرسال ردك إلى موظف التوثيق.'
            : 'تمت إضافة الملاحظة إلى سجل الطلب.');
    }

    public function issue(
        CertificateRequest $certificateRequest,
        Request $request,
        CertificateDocumentService $documents,
        CertificatePaymentController $payments,
        LocalEvmCertificateAnchor $anchor
    ): RedirectResponse {
        $this->authorizeReview($certificateRequest, $request->user());
        abort_unless($request->user()->can('issue-certificates'), 403, 'لا تملك صلاحية إصدار الشهادات.');
        abort_unless($certificateRequest->status === CertificateRequest::STATUS_APPROVED, 422);

        $generatedPath = null;
        $committed = false;
        try {
            $certificate = DB::transaction(function () use (
                $certificateRequest,
                $request,
                $documents,
                $payments,
                &$generatedPath
            ): Certificate {
                $record = CertificateRequest::query()->lockForUpdate()
                    ->with(['student', 'documents'])
                    ->findOrFail($certificateRequest->id);
                abort_unless(
                    $request->user()->role === 'admin' || (int) $record->assigned_to === (int) $request->user()->id,
                    403,
                    'يجب إسناد الطلب إلى حسابك قبل إصداره.'
                );
                abort_unless(
                    $record->status === CertificateRequest::STATUS_APPROVED && $record->certificate_id === null,
                    409
                );
                abort_unless(
                    is_string($record->student->student_number) && $record->student->student_number !== '',
                    422,
                    'لا يمكن إصدار الشهادة قبل تسجيل الرقم الأكاديمي للطالب.'
                );

                $sourceDocument = $record->documents->firstWhere('document_type', 'certificate');
                abort_unless($sourceDocument, 422, 'ملف الشهادة الأصلي مفقود من الطلب.');
                $number = 'VX-'.now()->format('Y').'-'.Str::upper(Str::random(10));
                $certificate = Certificate::create([
                    'certificate_number' => $number,
                    'user_id' => $record->student_id,
                    'issued_by' => $request->user()->id,
                    'student_name' => $record->student->name,
                    'student_number' => $record->student->student_number,
                    'student_email' => $record->student->email,
                    'degree' => $record->degree,
                    'faculty' => $record->faculty,
                    'major' => $record->major,
                    'gpa' => $record->gpa,
                    'graduation_date' => $record->graduation_date,
                    'honors' => $record->honors,
                    'file_path' => 'certificates/issued/'.$number.'.pdf',
                    'source_file_path' => $sourceDocument->path,
                    'file_hash' => str_repeat('0', 64),
                    'status' => 'pending_verification',
                    'issued_at' => now(),
                ]);

                $generatedPath = $documents->generate($certificate);
                $hash = hash_file('sha256', Storage::disk('local')->path($generatedPath));
                if (! is_string($hash)) {
                    throw new RuntimeException('تعذر حساب بصمة ملف الشهادة الناتج.');
                }

                $certificate->update([
                    'file_path' => $generatedPath,
                    'file_hash' => $hash,
                ]);
                $certificate->events()->create([
                    'actor_id' => $request->user()->id,
                    'event' => 'issued_from_request',
                    'details' => ['request_number' => $record->request_number],
                ]);
                $payments->ensureRecord($certificate);

                $record->update([
                    'certificate_id' => $certificate->id,
                    'status' => CertificateRequest::STATUS_ISSUED,
                ]);
                $record->events()->create([
                    'actor_id' => $request->user()->id,
                    'event' => 'certificate_issued',
                    'from_status' => CertificateRequest::STATUS_APPROVED,
                    'to_status' => CertificateRequest::STATUS_ISSUED,
                    'visibility' => 'student',
                    'message' => 'تم اعتماد الطلب وإصدار الشهادة. يمكنك فتحها من حسابك.',
                ]);

                return $certificate;
            });
            $committed = true;
        } finally {
            if (! $committed && is_string($generatedPath)) {
                Storage::disk('local')->delete($generatedPath);
            }
        }

        $anchored = $anchor->anchor($certificate, $request->user()->id);
        if (! $anchored) {
            $certificate->events()->create([
                'actor_id' => $request->user()->id,
                'event' => 'anchoring_pending',
                'details' => ['status' => 'pending_verification'],
            ]);
        }

        return redirect()->route('certificates.show', $certificate->certificate_number)
            ->with('status', $anchored
                ? 'تم إصدار الشهادة وربطها بسجل التوثيق.'
                : 'تم إصدار الشهادة. وسيكتمل ربطها بسجل التوثيق عند توفر الخدمة.');
    }

    private function allowedTransitions(CertificateRequest $record): array
    {
        return match ($record->status) {
            CertificateRequest::STATUS_SUBMITTED => [
                CertificateRequest::STATUS_UNDER_REVIEW,
                CertificateRequest::STATUS_NEEDS_INFORMATION,
                CertificateRequest::STATUS_REJECTED,
            ],
            CertificateRequest::STATUS_UNDER_REVIEW => [
                CertificateRequest::STATUS_NEEDS_INFORMATION,
                CertificateRequest::STATUS_APPROVED,
                CertificateRequest::STATUS_REJECTED,
            ],
            CertificateRequest::STATUS_NEEDS_INFORMATION => [
                CertificateRequest::STATUS_UNDER_REVIEW,
                CertificateRequest::STATUS_REJECTED,
            ],
            default => [],
        };
    }

    private function authorizeStaff(User $user): void
    {
        abort_unless($user->can('manage-certificate-requests'), 403);
    }

    private function authorizeReview(CertificateRequest $record, User $user): void
    {
        $this->authorizeStaff($user);
        abort_unless(
            $user->role === 'admin' || (int) $record->assigned_to === (int) $user->id,
            403,
            'يجب إسناد الطلب إلى حسابك قبل مراجعته.'
        );
    }

    private function authorizeView(CertificateRequest $record, User $user): void
    {
        abort_unless(
            $user->can('manage-certificate-requests')
                || ($user->role === 'student' && (int) $record->student_id === (int) $user->id),
            403
        );
    }
}
