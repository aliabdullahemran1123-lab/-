<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class StudentController extends Controller
{
    /**
     * يعرض شهادات الطالب المسجل مرتبة بالأحدث إصدارًا.
     */
    public function index(): View
    {
        $student = request()->user();
        $certificates = $student->certificates()->latest('issued_at')->get();
        foreach ($certificates as $certificate) {
            if (! $certificate->paymentRecord) {
                app(CertificatePaymentController::class)->ensureRecord($certificate);
            }
        }
        $certificates->load('paymentRecord');
        $studentRequests = $student->certificateRequests()
            ->latest()
            ->limit(5)
            ->get();

        return view('student.index', compact('student', 'certificates', 'studentRequests'));
    }
}