<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\User;
use App\Services\CertificateDocumentService;
use App\Services\LocalEvmCertificateAnchor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CertificateController extends Controller
{
    /**
     * يعرض قائمة حسابات الطلاب لاختيار صاحب الشهادة.
     */
    public function create(Request $request): View
    {
        $students = User::query()
            ->where('role', 'student')
            ->orderBy('name')
            ->get(['id', 'name', 'student_number', 'email', 'enrollment_year']);

        $selectedStudentId = $request->query('student_id');
        if (! $students->contains('id', (int) $selectedStudentId)) {
            $selectedStudentId = null;
        }

        return view('certificates.create', compact('students', 'selectedStudentId'));
    }

    /**
     * يتحقق من المدخلات، وينشئ الشهادة وملفها، ثم يحاول توثيقها على شبكة EVM المحلية.
     */
    public function store(
        Request $request,
        CertificateDocumentService $documents,
        LocalEvmCertificateAnchor $anchor,
        CertificatePaymentController $payments
    ): RedirectResponse {
        $data = $request->validate([
            'student_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'student')],
            'student_name' => ['required_without:student_id', 'string', 'max:255'],
            'student_number' => ['required_without:student_id', 'string', 'max:50'],
            'student_email' => ['required_without:student_id', 'email', 'max:255'],
            'degree' => ['required', 'string', 'max:100'],
            'faculty' => ['required', 'string', 'max:150'],
            'major' => ['required', 'string', 'max:150'],
            'gpa' => ['nullable', 'numeric', 'between:0,4'],
            'graduation_date' => ['required', 'date', 'before_or_equal:today'],
            'honors' => ['required', Rule::in(['ممتاز', 'جيد جدًا', 'جيد', 'مقبول'])],
            'certificate_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'student_id.required' => 'اختر الطالب المسجل.',
            'student_name.required_without' => 'الاسم الكامل مطلوب.',
            'student_number.required_without' => 'الرقم الأكاديمي مطلوب.',
            'student_email.required_without' => 'البريد الجامعي مطلوب.',
            'degree.required' => 'الدرجة العلمية مطلوبة.',
            'faculty.required' => 'الكلية مطلوبة.',
            'major.required' => 'التخصص مطلوب.',
            'gpa.between' => 'المعدل التراكمي يجب أن يكون بين 0 و 4.',
            'graduation_date.required' => 'تاريخ التخرج مطلوب.',
            'graduation_date.before_or_equal' => 'تاريخ التخرج يجب أن يكون اليوم أو قبل اليوم.',
            'honors.required' => 'التقدير مطلوب.',
            'certificate_file.mimes' => 'ملف الشهادة يجب أن يكون بصيغة PDF.',
            'certificate_file.max' => 'حجم ملف الشهادة لا يتجاوز 10 ميغابايت.',
        ]);

        $file = $data['certificate_file'] ?? null;
        unset($data['certificate_file']);
        /** موضع نسخة الملف المرفوعة قبل توليد نسخة الشهادة. */
        $sourcePath = $file?->store('certificates/source', 'local');
        $student = null;
        if (! empty($data['student_id'])) {
            $student = User::query()->where('role', 'student')->findOrFail($data['student_id']);
            $data['student_name'] = $student->name;
            $data['student_number'] = $student->student_number;
            $data['student_email'] = $student->email;
        } else {
            $student = User::query()
                ->where('student_number', $data['student_number'])
                ->where('email', $data['student_email'])
                ->first();
        }
        unset($data['student_id']);

        /** إنشاء سجل أولي قبل توليد الملف وحساب بصمته النهائية. */
        $certificate = Certificate::create([
            ...$data,
            'certificate_number' => 'VX-'.now()->format('Y').'-'.Str::upper(Str::random(10)),
            'user_id' => $student?->id,
            'issued_by' => $request->user()->id,
            'file_path' => '',
            'source_file_path' => $sourcePath,
            'file_hash' => str_repeat('0', 64),
            'status' => 'pending_verification',
            'issued_at' => now(),
        ]);
        $generatedPath = $documents->generate($certificate);
        $certificate->update([
            'file_path' => $generatedPath,
            'file_hash' => hash_file('sha256', Storage::disk('local')->path($generatedPath)),
        ]);
        $certificate->events()->create([
            'actor_id' => $request->user()->id,
            'event' => 'issued',
            'details' => ['status' => 'pending_verification'],
        ]);
        $payments->ensureRecord($certificate);
        /** نتيجة محاولة إرسال رقم الشهادة وبصمتها إلى شبكة EVM المحلية. */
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
                ? 'تم إصدار الشهادة وتوثيقها على شبكة EVM المحلية.'
                : 'تم إصدار الشهادة. سجلها بانتظار التوثيق على الشبكة.');
    }

    /**
     * يعيد محاولة توثيق شهادة ما زالت بانتظار التسجيل على شبكة EVM المحلية.
     */
    public function anchor(string $certificate, LocalEvmCertificateAnchor $anchor): RedirectResponse
    {
        abort_unless(request()->user()->can('issue-certificates'), 403);
        $record = Certificate::where('certificate_number', $certificate)->firstOrFail();
        $anchored = $record->status === 'pending_verification'
            && $anchor->anchor($record, request()->user()->id);
        if (! $anchored && $record->status === 'pending_verification') {
            $record->events()->create([
                'actor_id' => request()->user()->id,
                'event' => 'anchoring_retry_failed',
                'details' => ['status' => 'pending_verification'],
            ]);
        }

        return back()->with('status', $anchored
            ? 'تم توثيق الشهادة على شبكة EVM المحلية.'
            : 'تعذر التوثيق الآن؛ بقيت الشهادة بانتظار التوثيق.');
    }

    /**
     * يعرض الشهادة للموظفين أو للطالب المرتبط بها فقط.
     */
    public function show(string $certificate, CertificateDocumentService $documents, CertificatePaymentController $payments): View
    {
        $record = Certificate::where('certificate_number', $certificate)->firstOrFail();
        $user = request()->user();

        /** السماح للموظف المخول أو لصاحب الشهادة المسجل فقط. */
        abort_unless(
            $user
                && ($user->can('issue-certificates')
                || $user->can('manage-payments')
                || ($user->role === 'student' && (int) $record->user_id === (int) $user->getKey())),
            403
        );

        $paymentRecord = $payments->ensureRecord($record);
        $unlocked = $user->can('issue-certificates')
            || $user->can('manage-payments')
            || $paymentRecord->isUnlocked();
        $payments->recordViewAttempt(
            $record,
            $user?->getKey(),
            $unlocked ? 'certificate_viewed' : 'certificate_view_blocked'
        );

        $blockchainEvent = $record->events()
            ->where('event', 'anchored_to_local_evm')
            ->latest('id')
            ->first();
        $blockchainDetails = $blockchainEvent?->details ?? [];
        if (isset($blockchainDetails['anchored_at']) && is_numeric($blockchainDetails['anchored_at'])) {
            $blockchainDetails['anchored_at'] = Carbon::createFromTimestamp(
                (int) $blockchainDetails['anchored_at']
            )->format('d/m/Y H:i');
        }

        return view('certificates.show', [
            'certificate' => $record,
            'blockchainDetails' => $blockchainDetails,
            'qrSvg' => $documents->verificationQr($record),
            'paymentRecord' => $paymentRecord,
            'certificateUnlocked' => $unlocked,
        ]);
    }

    /**
     * ينزّل ملف الشهادة بعد التحقق من صلاحية المستخدم ووجود الملف.
     */
    public function download(string $certificate, CertificatePaymentController $payments)
    {
        $record = Certificate::where('certificate_number', $certificate)->firstOrFail();
        $user = request()->user();

        /** تطبيق قاعدة الوصول نفسها على تنزيل ملف الشهادة. */
        abort_unless(
            $user
                && ($user->can('issue-certificates')
                || $user->can('manage-payments')
                || ($user->role === 'student' && (int) $record->user_id === (int) $user->getKey())),
            403
        );

        $paymentRecord = $payments->ensureRecord($record);
        if ($user->role === 'student' && ! $paymentRecord->isUnlocked()) {
            $payments->recordViewAttempt($record, $user->getKey(), 'certificate_download_blocked');
            abort(402, 'Payment threshold has not been met.');
        }

        $payments->recordViewAttempt($record, $user->getKey(), 'certificate_downloaded');

        abort_unless(Storage::disk('local')->exists($record->file_path), 404);

        return Storage::disk('local')->download($record->file_path, $record->certificate_number.'.pdf');
    }
}
