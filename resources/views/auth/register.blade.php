@extends('layouts.auth')

@section('title', 'إنشاء حساب طالب')

@section('content')
{{-- إنشاء حساب طالب وربطه بالبيانات الأكاديمية. --}}
<section class="auth-heading">
    <span class="auth-step">الطلاب والخريجون <i></i> حساب جديد</span>
    <h1>أنشئ مساحتك.</h1>
    <p>اربط حسابك بسجلك الأكاديمي في الجامعة.</p>
</section>
@if ($errors->any())
    <div class="form-feedback" role="alert">{{ $errors->first() }}</div>
@endif
{{-- حالة Alpine الوحيدة هنا تتحكم بإظهار كلمة المرور. --}}
<form class="auth-form" method="POST" action="{{ route('register.store') }}" x-data="{ showPassword: false }">
    @csrf
    <label class="field-label">الاسم الكامل
        <span class="field-wrap"><span class="field-icon">ع</span><input name="name" type="text" autocomplete="name" value="{{ old('name') }}" placeholder="كما يظهر في السجل الجامعي" required></span>
    </label>
    <div class="auth-fields-split">
        <label class="field-label">الرقم الأكاديمي
            <span class="field-wrap"><span class="field-icon">#</span><input name="student_number" type="text" inputmode="numeric" value="{{ old('student_number') }}" placeholder="2021••••" required></span>
        </label>
        <label class="field-label">سنة الالتحاق
            <span class="field-wrap"><span class="field-icon">◷</span><select name="enrollment_year" required><option value="">اختر السنة</option>@for ($year = now()->year; $year >= now()->year - 20; $year--)<option value="{{ $year }}" @selected(old('enrollment_year') == $year)>{{ $year }}</option>@endfor</select></span>
        </label>
    </div>
    <label class="field-label">البريد الإلكتروني الجامعي
        <span class="field-wrap"><span class="field-icon">@</span><input name="email" type="email" autocomplete="email" value="{{ old('email') }}" placeholder="name@msu.edu.ye" required></span>
    </label>
    <label class="field-label">كلمة المرور
        <span class="field-wrap"><span class="field-icon">⌑</span><input name="password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="8 أحرف على الأقل" minlength="8" required><button class="field-action" type="button" @click="showPassword = !showPassword" x-text="showPassword ? 'إخفاء' : 'إظهار'"></button></span>
    </label>
    <label class="field-label">تأكيد كلمة المرور
        <span class="field-wrap"><span class="field-icon">⌑</span><input name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required></span>
    </label>
    <label class="check-label consent-label"><input name="consent" type="checkbox" value="1" required><span class="check-box"></span><span>أوافق على استخدام بياناتي للتحقق من سجلي الأكاديمي.</span></label>
    <button class="auth-submit" type="submit">إنشاء حساب <span>←</span></button>
</form>
<div class="auth-switch"><span>لديك حساب بالفعل؟</span><a href="{{ route('login') }}">تسجيل الدخول <span>↗</span></a></div>
<div class="auth-security"><span class="security-glyph">✳</span><span>التحقق برقمك الأكاديمي <i>·</i> لا حسابات مؤسسية</span><code>UMS / STUDENT</code></div>
@endsection
