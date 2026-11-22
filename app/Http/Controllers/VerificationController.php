<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VerificationController extends Controller
{
    /**
     * يعرض نتيجة البحث ويتحقق من سلامة ملف الشهادة الموثقة.
     */
    public function show(Request $request): View
    {
        /** رمز الشهادة الوارد من رابط صفحة التحقق. */
        $code = trim((string) $request->query('code', ''));
        $certificate = $code === ''
            ? null
            : Certificate::where('certificate_number', $code)->first();

        /** الحالة التي تحدد نتيجة التحقق المعروضة للمستخدم. */
        $state = 'search';

        if ($code !== '' && ! $certificate) {
            $state = 'not-found';
        } elseif ($certificate?->status === 'revoked') {
            $state = 'revoked';
        } elseif ($certificate?->status === 'verified') {
            $fileExists = Storage::disk('local')->exists($certificate->file_path);
            /** مقارنة بصمة الملف الحالية بالبصمة المسجلة عند الإصدار. */
            $currentHash = $fileExists
                ? hash_file('sha256', Storage::disk('local')->path($certificate->file_path))
                : false;
            $state = is_string($currentHash) && hash_equals($certificate->file_hash, $currentHash)
                ? 'valid'
                : 'integrity-error';
        } elseif ($certificate) {
            $state = 'pending';
        }

        return view('verify.show', compact('certificate', 'state', 'code'));
    }
}