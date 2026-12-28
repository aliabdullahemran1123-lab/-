<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\CertificatePaymentController;

// صفحات الدخول والتسجيل وإجراءات الحساب العامة.
Route::get('/', DashboardController::class)->middleware('auth')->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::get('/register', [AuthController::class, 'showRegistration'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
// إدارة حسابات الطلاب وإصدار الشهادات مقصورة على الموظفين المخولين.
Route::get('/students/create', [AuthController::class, 'showStudentRegistration'])->middleware(['auth', 'can:issue-certificates'])->name('students.create');
Route::post('/students', [AuthController::class, 'registerStudentByStaff'])->middleware(['auth', 'can:issue-certificates'])->name('students.store');
Route::get('/students', [AuthController::class, 'indexStudents'])->middleware(['auth', 'can:issue-certificates'])->name('students.index');
// بوابة الشهادات متاحة للطالب المسجل فقط.
Route::get('/student', [StudentController::class, 'index'])->middleware(['auth', 'can:student-portal'])->name('student.index');
Route::get('/certificates/create', [CertificateController::class, 'create'])->middleware(['auth', 'can:issue-certificates'])->name('certificates.create');
Route::post('/certificates', [CertificateController::class, 'store'])->middleware(['auth', 'can:issue-certificates'])->name('certificates.store');
Route::post('/certificates/{certificate}/anchor', [CertificateController::class, 'anchor'])->middleware(['auth', 'can:issue-certificates'])->name('certificates.anchor');
// التحقق العام لا يتطلب تسجيل الدخول؛ عرض الملفات وإدارتها يتطلب المصادقة.
Route::get('/certificates/{certificate}/download', [CertificateController::class, 'download'])->middleware('auth')->name('certificates.download');
Route::get('/certificates/{certificate}', [CertificateController::class, 'show'])->middleware('auth')->name('certificates.show');
Route::post('/certificates/{certificate}/payment', [CertificatePaymentController::class, 'pay'])->middleware('auth')->name('certificates.payment.pay');
Route::post('/certificates/{certificate}/payment/unlock', [CertificatePaymentController::class, 'manualUnlock'])->middleware(['auth', 'can:issue-certificates'])->name('certificates.payment.unlock');
Route::post('/certificates/{certificate}/payment/revoke', [CertificatePaymentController::class, 'revokeManualUnlock'])->middleware(['auth', 'can:issue-certificates'])->name('certificates.payment.revoke');
Route::get('/payment-settings', [CertificatePaymentController::class, 'settingsPage'])->middleware(['auth', 'can:issue-certificates'])->name('payments.settings');
Route::post('/payment-settings', [CertificatePaymentController::class, 'updateSettings'])->middleware(['auth', 'can:issue-certificates'])->name('payments.settings.update');
Route::get('/verify', [VerificationController::class, 'show'])->name('verify.show');
