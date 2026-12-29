<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * يعرض نموذج الدخول أو يوجّه المستخدم المسجل بحسب دوره.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->role === 'student' ? 'student.index' : 'home');
        }

        return view('auth.login');
    }

    /**
     * يتحقق من بيانات الدخول ويجدد معرّف الجلسة عند النجاح.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'بيانات الدخول غير صحيحة.'])->onlyInput('email');
        }

        if (! Auth::user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'هذا الحساب موقوف. يرجى التواصل مع مسؤول النظام.']);
        }

        $request->session()->regenerate();

        $user = Auth::user();
        if ($user->role === 'student') {
            return redirect()->route('student.index');
        }

        foreach ([
            'view-dashboard' => 'home',
            'manage-certificate-requests' => 'certificate-requests.index',
            'manage-students' => 'students.index',
            'issue-certificates' => 'certificates.create',
            'manage-payments' => 'payments.settings',
            'manage-staff-users' => 'staff-users.index',
        ] as $permission => $route) {
            if ($user->can($permission)) {
                return redirect()->route($route);
            }
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withErrors(['email' => 'لا توجد صلاحيات مفعلة لهذا الحساب. يرجى التواصل مع مسؤول النظام.']);
    }

    /**
     * يعرض نموذج التسجيل أو يوجّه المستخدم المسجل إلى بوابة الطالب.
     */
    public function showRegistration(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('student.index');
        }

        return view('auth.register');
    }

    /**
     * ينشئ حساب طالب ويربط به الشهادات المطابقة لرقمه وبريده.
     */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'student_number' => ['required', 'string', 'max:50', 'unique:users,student_number'],
            'enrollment_year' => ['required', 'integer', 'between:1990,'.now()->year],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'consent' => ['accepted'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'student_number' => $data['student_number'],
            'enrollment_year' => $data['enrollment_year'],
            'email' => $data['email'],
            'password' => $data['student_number'],
            'role' => 'student',
        ]);

        /** الشهادات غير المرتبطة المطابقة لبيانات الطالب الجديد. */
        $certificates = Certificate::query()
            ->whereNull('user_id')
            ->where('student_number', $user->student_number)
            ->where('student_email', $user->email)
            ->get();

        foreach ($certificates as $certificate) {
            $certificate->update(['user_id' => $user->id]);
            $certificate->events()->create([
                'actor_id' => $user->id,
                'event' => 'linked_to_student',
                'details' => ['method' => 'registration_student_number_and_email'],
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('student.index');
    }

    /**
     * يعرض نموذج إنشاء حساب طالب بواسطة الموظف.
     */
    public function showStudentRegistration(): View
    {
        return view('students.create');
    }

    /**
     * يعرض قائمة حسابات الطلاب المسجلة للموظفين المخولين.
     */
    public function indexStudents(): View
    {
        $students = User::query()
            ->where('role', 'student')
            ->withCount('certificates')
            ->orderBy('name')
            ->get();

        return view('students.index', compact('students'));
    }

    /**
     * ينشئ حساب الطالب نيابةً عنه ويربط الشهادات المطابقة.
     */
    public function registerStudentByStaff(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'student_number' => ['required', 'string', 'max:50', 'unique:users,student_number'],
            'enrollment_year' => ['required', 'integer', 'between:1990,'.now()->year],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'student_number' => $data['student_number'],
            'enrollment_year' => $data['enrollment_year'],
            'email' => $data['email'],
            'password' => $data['student_number'],
            'role' => 'student',
        ]);

        /** الشهادات غير المرتبطة المطابقة لبيانات الحساب المنشأ. */
        $certificates = Certificate::query()
            ->whereNull('user_id')
            ->where('student_number', $user->student_number)
            ->where('student_email', $user->email)
            ->get();

        foreach ($certificates as $certificate) {
            $certificate->update(['user_id' => $user->id]);
            $certificate->events()->create([
                'actor_id' => $request->user()->id,
                'event' => 'linked_to_student',
                'details' => [
                    'method' => 'staff_registration',
                    'created_for_user_id' => $user->id,
                ],
            ]);
        }

        return redirect()->route('students.create')
            ->with('status', 'تم إنشاء حساب الطالب وربط الشهادات المطابقة عند وجودها.');
    }

    /**
     * ينهي جلسة المستخدم ويبطل رمز الجلسة الحالي.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
