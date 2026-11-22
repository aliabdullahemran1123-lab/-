@extends('layouts.portal')

@section('title', 'تسجيل طالب')

@section('content')
{{-- نموذج تسجيل الطالب مع إعادة القيم والتنبيهات بعد الإرسال. --}}
<div class="workflow-page">
    <a class="back-link" href="{{ route('home') }}"><span>→</span> العودة إلى لوحة الجامعة</a>
    <header class="workflow-heading">
        <div>
            <div class="section-overline">إدارة الطلاب <span>· حساب جديد</span></div>
            <h1>تسجيل طالب من لوحة الجامعة</h1>
            <p>أنشئ حسابًا للطالب حتى يظهر في قائمة إصدار الشهادات.</p>
        </div>
        <span class="workflow-code">UMS / STUDENT</span>
    </header>

    <div class="wizard-layout">
        <section class="wizard-main">
            @if (session('status'))
                <div class="form-feedback" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="form-feedback" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('students.store') }}" class="auth-form">
                @csrf
                <label class="field-label">الاسم الكامل
                    <span class="field-wrap"><span class="field-icon">ع</span><input name="name" type="text" value="{{ old('name') }}" autocomplete="name" placeholder="الاسم كما يظهر في الشهادة" required></span>
                </label>
                <div class="auth-fields-split">
                    <label class="field-label">الرقم الأكاديمي
                        <span class="field-wrap"><span class="field-icon">#</span><input name="student_number" type="text" value="{{ old('student_number') }}" placeholder="2021-00000" required></span>
                    </label>
                    <label class="field-label">سنة الالتحاق
                        <span class="field-wrap"><span class="field-icon">◷</span><select name="enrollment_year" required>
                            <option value="">اختر السنة</option>
                            @for ($year = now()->year; $year >= now()->year - 20; $year--)
                                <option value="{{ $year }}" @selected(old('enrollment_year') == $year)>{{ $year }}</option>
                            @endfor
                        </select></span>
                    </label>
                </div>
                <label class="field-label">البريد الجامعي
                    <span class="field-wrap"><span class="field-icon">@</span><input name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="student@msu.edu.ye" required></span>
                </label>
                <label class="field-label">كلمة مرور مؤقتة
                    <span class="field-wrap"><span class="field-icon">⌑</span><input name="password" type="password" autocomplete="new-password" minlength="8" required></span>
                </label>
                <label class="field-label">تأكيد كلمة المرور
                    <span class="field-wrap"><span class="field-icon">⌑</span><input name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required></span>
                </label>
                <button class="auth-submit" type="submit">إنشاء حساب الطالب <span>←</span></button>
            </form>
        </section>
        <aside class="wizard-aside">
            <div class="aside-ornament">⌑</div>
            <span class="aside-kicker">سجل الطلاب</span>
            <h2>حساب موحد.<br>شهادة مرتبطة.</h2>
            <p>يتم ربط الشهادات السابقة المطابقة تلقائيًا عندما تطابق بيانات الطالب الرقم الأكاديمي والبريد الجامعي.</p>
            <div class="aside-rule"></div>
            <div class="aside-meta"><span>صلاحية الإنشاء</span><strong>موظف التسجيل / المدير</strong></div>
            <div class="aside-meta"><span>الدور الناتج</span><strong>طالب</strong></div>
        </aside>
    </div>
</div>
@endsection
