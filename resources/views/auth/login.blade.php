@extends('layouts.auth')

@section('title', 'تسجيل الدخول')

@section('content')
{{-- نموذج دخول الطالب أو موظف الجامعة مع تنبيهات التحقق. --}}
<section class="auth-heading">
    <span class="auth-step">مساحة الجامعة <i></i> دخول آمن</span>
    <h1>مرحبًا بعودتك.</h1>
    <p>سجّل الدخول للوصول إلى سجلك الأكاديمي.</p>
</section>
@if ($errors->any())
    <div class="form-feedback" role="alert">{{ $errors->first() }}</div>
@endif
{{-- email وpassword مرتبطان بالنموذج؛ fillAccount يملأ بيانات العرض وshowPassword يبدّل إخفاءها. --}}
<form class="auth-form" method="POST" action="{{ route('login.store') }}" x-data="{ showPassword: false, email: @js(old('email', '')), password: '', fillAccount(role) { this.email = role === 'student' ? 'student@verixa.test' : 'registrar@verixa.test'; this.password = role === 'student' ? 'StudentDemo2026!' : 'UniversityDemo2026!'; } }">
    @csrf
    <div class="demo-account-actions" role="group" aria-label="تعبئة حساب للدخول">
        <button type="button" @click="fillAccount('student')">حساب الطالب</button>
        <button type="button" @click="fillAccount('university')">حساب الجامعة</button>
    </div>
    <label class="field-label">البريد الإلكتروني الجامعي
        <span class="field-wrap"><span class="field-icon">@</span><input x-model="email" name="email" type="email" autocomplete="username" placeholder="name@msu.edu.ye" required></span>
    </label>
    <label class="field-label">كلمة المرور
        <span class="field-wrap"><span class="field-icon">⌑</span><input x-model="password" name="password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" placeholder="••••••••••" required><button class="field-action" type="button" @click="showPassword = !showPassword" x-text="showPassword ? 'إخفاء' : 'إظهار'"></button></span>
    </label>
    <div class="auth-options"><label class="check-label"><input name="remember" type="checkbox" value="1"><span class="check-box"></span> تذكرني</label><span>لاستعادة الحساب تواصل مع الجامعة</span></div>
    <button class="auth-submit" type="submit">تسجيل الدخول <span>←</span></button>
</form>
<div class="auth-switch"><span>ليس لديك حساب؟</span><a href="{{ route('register') }}">إنشاء حساب طالب <span>↗</span></a></div>
<div class="auth-security"><span class="security-glyph">✳</span><span>اتصال محمي <i>·</i> جامعة العلوم الحديثة</span><code>UMS / SECURE</code></div>
@endsection
