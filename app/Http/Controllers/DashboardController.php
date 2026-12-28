<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * يوجّه الطلاب إلى بوابتهم ويعرض ملخص الشهادات للموظفين المخولين.
     */
    public function __invoke(): View|RedirectResponse
    {
        $user = request()->user();

        if ($user->role === 'student') {
            return redirect()->route('student.index');
        }

        /** لا يُعرض ملخص الإدارة إلا لمن اجتاز بوابة إصدار الشهادات. */
        abort_unless($user->can('issue-certificates'), 403);

        $certificates = Certificate::query()->latest('issued_at')->limit(20)->get();
        $totalCertificates = Certificate::count();
        $verifiedCertificates = Certificate::where('status', 'verified')->count();
        $pendingCertificates = Certificate::where('status', 'pending_verification')->count();

        /** تهيئة السجلات بالشكل الذي تحتاجه لوحة العرض. */
        $records = $certificates->map(fn (Certificate $certificate): array => [
            'id' => $certificate->id,
            'name' => $certificate->student_name,
            'initial' => mb_substr($certificate->student_name, 0, 1),
            'tone' => 'tone-lilac',
            'studentId' => $certificate->student_number,
            'degree' => $certificate->degree,
            'major' => $certificate->major,
            'date' => $certificate->issued_at->format('d/m/Y'),
            'status' => $certificate->status === 'verified' ? 'verified' : 'pending',
            'hash' => substr($certificate->file_hash, 0, 8).'…'.substr($certificate->file_hash, -4),
            'url' => route('certificates.show', $certificate->certificate_number),
        ]);
        $degreeOptions = $certificates->pluck('degree')->filter()->unique()->sort()->values();
        $majorOptions = $certificates->pluck('major')->filter()->unique()->sort()->values();

        return view('welcome', compact(
            'records',
            'degreeOptions',
            'majorOptions',
            'totalCertificates',
            'verifiedCertificates',
            'pendingCertificates'
        ));
    }
}