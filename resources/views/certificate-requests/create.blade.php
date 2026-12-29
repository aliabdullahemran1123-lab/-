@extends('layouts.portal')

@section('title', 'طلب توثيق شهادة')

@section('content')
<div class="workflow-page certificate-request-page">
    <a class="back-link" href="{{ auth()->user()->role === 'student' ? route('student.index') : route('certificate-requests.index') }}">
        <span>→</span> العودة
    </a>
    <header class="workflow-heading">
        <div>
            <div class="section-overline">طلبات التوثيق <span>· طلب جديد</span></div>
            <h1>إرسال طلب توثيق شهادة</h1>
            <p>أرفق الشهادة وكشف الدرجات. سيظهر مسار المراجعة والتحديثات في حساب الطالب.</p>
        </div>
    </header>

    @if ($errors->any())
        <div class="form-feedback" role="alert">
            <strong>يرجى مراجعة البيانات والمرفقات:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if (session('status'))
        <div class="form-feedback" role="status">{{ session('status') }}</div>
    @endif

    <form class="request-form" method="POST" action="{{ route('certificate-requests.store') }}" enctype="multipart/form-data">
        @csrf
        <section class="request-form-section">
            <div class="form-section-title"><span>01</span><div><h2>الطالب والمؤهل</h2><p>الطالب المسجل هو صاحب الطلب، والموظف يستطيع التقديم نيابةً عنه.</p></div></div>
            @if (auth()->user()->role === 'student')
                <div class="request-student-card">
                    <strong>{{ $student->name }}</strong>
                    <span>الرقم الأكاديمي: <b dir="ltr">{{ $student->student_number }}</b></span>
                    <span>{{ $student->email }}</span>
                </div>
            @else
                <label class="request-field">الطالب المسجل
                    <select name="student_id" required>
                        <option value="">اختر الطالب</option>
                        @foreach ($students as $studentOption)
                            <option value="{{ $studentOption->id }}" @selected(old('student_id') == $studentOption->id)>
                                {{ $studentOption->name }} — {{ $studentOption->student_number }} — {{ $studentOption->email }}
                            </option>
                        @endforeach
                    </select>
                </label>
            @endif
            <div class="request-form-grid">
                <label class="request-field">الدرجة العلمية
                    <select name="degree" required>
                        <option value="">اختر الدرجة</option>
                        @foreach (['بكالوريوس', 'ماجستير', 'دكتوراه', 'دبلوم'] as $degree)
                            <option value="{{ $degree }}" @selected(old('degree') === $degree)>{{ $degree }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="request-field">الكلية
                    <input name="faculty" value="{{ old('faculty') }}" maxlength="150" required>
                </label>
                <label class="request-field">التخصص
                    <input name="major" value="{{ old('major') }}" maxlength="150" required>
                </label>
                <label class="request-field">المعدل التراكمي (اختياري)
                    <input name="gpa" type="number" inputmode="decimal" min="0" max="4" step="0.01" value="{{ old('gpa') }}">
                </label>
                <label class="request-field">تاريخ التخرج
                    <input name="graduation_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('graduation_date') }}" required>
                </label>
                <label class="request-field">التقدير
                    <select name="honors" required>
                        <option value="">اختر التقدير</option>
                        @foreach (['ممتاز', 'جيد جدًا', 'جيد', 'مقبول'] as $honor)
                            <option value="{{ $honor }}" @selected(old('honors') === $honor)>{{ $honor }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </section>

        <section class="request-form-section">
            <div class="form-section-title"><span>02</span><div><h2>المستندات المطلوبة</h2><p>PDF أو صورة JPG/PNG، بحد أقصى 10 ميغابايت لكل ملف.</p></div></div>
            <div class="request-form-grid">
                <label class="request-field">الشهادة الأكاديمية الأصلية <span class="required-mark">مطلوب</span>
                    <input type="file" name="certificate_file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                </label>
                <label class="request-field">كشف الدرجات <span class="required-mark">مطلوب</span>
                    <input type="file" name="transcript_file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                </label>
                <label class="request-field request-field-wide">مرفقات إضافية (اختياري، حتى 5 ملفات)
                    <input type="file" name="supporting_files[]" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple>
                </label>
            </div>
            <p class="request-privacy-note">تُحفظ المرفقات في مساحة خاصة، ولا تظهر إلا لصاحب الطلب وموظفي التوثيق المخولين.</p>
        </section>
        <div class="request-form-actions">
            <a class="secondary-button" href="{{ auth()->user()->role === 'student' ? route('student.index') : route('certificate-requests.index') }}">إلغاء</a>
            <button class="primary-action" type="submit">إرسال الطلب للمراجعة <span>←</span></button>
        </div>
    </form>
</div>
@endsection
