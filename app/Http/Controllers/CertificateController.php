<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\User;
use App\Services\CertificateDocumentService;
use App\Services\FabricCertificateAnchor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CertificateController extends Controller
{
    /**
     * يعرض قائمة حسابات الطلاب لاختيار صاحب الشهادة.
     */
    public function create(): View
    {
        $students = User::query()
            ->where('role', 'student')
            ->orderBy('name')
            ->get(['id', 'name', 'student_number', 'email', 'enrollment_year']);

        return view('certificates.create', compact('students'));
    }

    /**
     * يتحقق من المدخلات، وينشئ الشهادة وملفها، ثم يحاول توثيقها عبر Fabric.
     */
    public function store(
        Request $request,
        CertificateDocumentService $documents,
        FabricCertificateAnchor $anchor
    ): RedirectResponse
    {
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
        /** نتيجة محاولة إرسال بيانات الشهادة إلى شبكة Fabric. */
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
                ? 'تم إصدار الشهادة وتوثيقها على شبكة الجامعة.'
                : 'تم إصدار الشهادة. سجلها بانتظار التوثيق على الشبكة.');
    }

    /**
     * يعيد محاولة توثيق شهادة ما زالت بانتظار التسجيل على Fabric.
     */
    public function anchor(string $certificate, FabricCertificateAnchor $anchor): RedirectResponse
    {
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
            ? 'تم توثيق الشهادة على الشبكة.'
            : 'تعذر التوثيق الآن؛ بقيت الشهادة بانتظار التوثيق.');
    }

    /**
     * يعرض الشهادة للموظفين أو للطالب المرتبط بها فقط.
     */
    public function show(string $certificate, CertificateDocumentService $documents): View
    {
        $record = Certificate::where('certificate_number', $certificate)->firstOrFail();
        $user = request()->user();

        /** السماح للموظف المخول أو لصاحب الشهادة المسجل فقط. */
        abort_unless(
            $user
                && (in_array($user->role, ['registrar', 'admin'], true)
                || ($user->role === 'student' && (int) $record->user_id === (int) $user->getKey())),
            403
        );

        return view('certificates.show', [
            'certificate' => $record,
            'qrSvg' => $documents->verificationQr($record),
        ]);
    }

    /**
     * ينزّل ملف الشهادة بعد التحقق من صلاحية المستخدم ووجود الملف.
     */
    public function download(string $certificate)
    {
        $record = Certificate::where('certificate_number', $certificate)->firstOrFail();
        $user = request()->user();

        /** تطبيق قاعدة الوصول نفسها على تنزيل ملف الشهادة. */
        abort_unless(
            $user
                && (in_array($user->role, ['registrar', 'admin'], true)
                || ($user->role === 'student' && (int) $record->user_id === (int) $user->getKey())),
            403
        );

        abort_unless(Storage::disk('local')->exists($record->file_path), 404);

        return Storage::disk('local')->download($record->file_path, $record->certificate_number.'.pdf');
    }
}