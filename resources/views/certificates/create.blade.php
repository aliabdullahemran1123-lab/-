@extends('layouts.portal')

@section('title', 'إصدار شهادة')

@section('content')
{{-- معالج الإصدار يحتفظ بالبيانات في form ويحدد المسار عبر step (1–3). --}}
<div class="workflow-page" x-data="certificateWizard(@js($students), @js($selectedStudentId))">
    <a class="back-link" href="{{ route('home') }}"><span>→</span> العودة إلى السجل</a>
    <header class="workflow-heading"><div><div class="section-overline">إدارة الشهادات <span>· إصدار جديد</span></div><h1>إصدار شهادة أكاديمية</h1><p>أدخل بيانات الخريج، ثم راجع الشهادة قبل توثيقها.</p></div><span class="workflow-code">UMS / CERTIFICATE</span></header>
    {{-- مؤشر الانتقال من بيانات الطالب إلى المؤهل ثم المراجعة والإصدار. --}}
    <div class="wizard-steps" aria-label="خطوات الإصدار">
        <div class="wizard-step" :class="{ 'step-current': step === 1, 'step-done': step > 1 }"><span class="step-marker" x-text="step > 1 ? '✓' : '01'"></span><span>بيانات الطالب</span></div><i></i>
        <div class="wizard-step" :class="{ 'step-current': step === 2, 'step-done': step > 2 }"><span class="step-marker" x-text="step > 2 ? '✓' : '02'"></span><span>بيانات المؤهل</span></div><i></i>
        <div class="wizard-step" :class="{ 'step-current': step === 3 }"><span class="step-marker">03</span><span>المراجعة والإصدار</span></div>
    </div>
    <div class="wizard-layout">
        <section class="wizard-main">
            <form method="POST" action="{{ route('certificates.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="student_id" x-bind:value="selectedStudentId">
                <input type="hidden" name="student_name" x-bind:value="form.name">
                <input type="hidden" name="student_number" x-bind:value="form.studentId">
                <input type="hidden" name="student_email" x-bind:value="form.email">
                <input type="hidden" name="degree" x-bind:value="form.degree">
                <input type="hidden" name="faculty" x-bind:value="form.faculty">
                <input type="hidden" name="major" x-bind:value="form.major">
                <input type="hidden" name="gpa" x-bind:value="form.gpa">
                <input type="hidden" name="graduation_date" x-bind:value="form.graduationDate">
                <input type="hidden" name="honors" x-bind:value="form.honors">
                @if ($errors->any())
                    <div class="form-feedback" role="alert">
                        <strong>تعذر اعتماد الشهادة بسبب البيانات التالية:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                {{-- الخطوة الأولى: اختيار طالب وملء بياناته من السجل. --}}
                <div x-show="step === 1" x-transition.opacity>
                    <div class="form-section-title"><span>01</span><div><h2>بيانات الطالب</h2><p>أدخل البيانات المطابقة للسجل الجامعي.</p></div></div>
                    <div class="form-grid">
                        <label class="wide-field">اختر الطالب المسجل
                            <select x-model="selectedStudentId" @change="selectStudent" required>
                                <option value="">اختر طالبًا</option>
                                @foreach ($students as $student)
                                    <option value="{{ $student->id }}">{{ $student->name }} — {{ $student->student_number }} — {{ $student->email }}</option>
                                @endforeach
                            </select>
                        </label>
                        <section class="student-record-summary wide-field" x-show="selectedStudentId" x-cloak aria-live="polite">
                            <h3>البيانات الأساسية للطالب</h3>
                            <dl>
                                <div><dt>الاسم الكامل</dt><dd x-text="form.name"></dd></div>
                                <div><dt>الرقم الأكاديمي</dt><dd dir="ltr" x-text="form.studentId"></dd></div>
                                <div><dt>البريد الجامعي</dt><dd x-text="form.email"></dd></div>
                                <div><dt>سنة الالتحاق</dt><dd x-text="form.enrollmentYear || 'غير مسجل'"></dd></div>
                            </dl>
                        </section>
                    </div>
                </div>
                {{-- الخطوة الثانية: إدخال بيانات المؤهل والتحقق من الحقول المطلوبة. --}}
                <div x-show="step === 2" x-transition.opacity x-cloak>
                    <div class="form-section-title"><span>02</span><div><h2>بيانات المؤهل</h2><p>حدد تفاصيل الدرجة التي تمنحها الجامعة.</p></div></div>
                    <div class="form-grid">
                        <label>الدرجة العلمية<select x-model="form.degree"><option>بكالوريوس</option><option>ماجستير</option><option>دبلوم</option></select></label>
                        <label>الكلية<select x-model="form.faculty"><option value="">اختر الكلية</option><option>كلية الحاسوب وتقنية المعلومات</option><option>كلية العلوم الإدارية</option><option>كلية العلوم الطبية</option><option>كلية الهندسة</option></select></label>
                        <label>التخصص<input x-model="form.major" required placeholder="التخصص الأكاديمي"></label>
                        <label>المعدل التراكمي<input x-model="form.gpa" inputmode="decimal" placeholder="مثال: 3.75"></label>
                        <label>تاريخ التخرج<input x-model="form.graduationDate" type="date" required></label>
                        <label>التقدير<select x-model="form.honors"><option>ممتاز</option><option>جيد جدًا</option><option>جيد</option><option>مقبول</option></select></label>
                    </div>
                </div>
                {{-- الخطوة الثالثة: معاينة البيانات وإرفاق ملف اختياري قبل الإرسال. --}}
                <div x-show="step === 3" x-transition.opacity x-cloak>
                    <div class="form-section-title"><span>03</span><div><h2>مراجعة الشهادة</h2><p>تحقق من البيانات قبل اعتماد الإصدار.</p></div></div>
                    <div class="review-document">
                        <div class="review-doc-head"><span class="review-seal">ع</span><div>جامعة العلوم الحديثة<small>MODERN SCIENCES UNIVERSITY</small></div><span class="review-doc-code">ACADEMIC / RECORD</span></div>
                        <div class="review-doc-rule"></div><span class="review-kicker">تشهد جامعة العلوم الحديثة بأن</span>
                        <strong class="review-student" x-text="form.name || 'اسم الطالب'" dir="rtl"></strong>
                        <p>قد أتم/أتمت متطلبات الحصول على درجة</p><strong class="review-degree" x-text="form.degree + ' في ' + (form.major || 'التخصص')"></strong>
                        <div class="review-doc-foot"><span>تاريخ التخرج <b x-text="form.graduationDate || '—'"></b></span><span>الكلية <b x-text="form.faculty || '—'"></b></span><span class="review-stamp">ختم الجامعة</span></div>
                    </div>
                    <div class="review-note"><span>⌑</span> بعد الإصدار تُنشأ نسخة PDF ورمز تحقق، وتسجل بصمتها ضمن سجل الجامعة.</div>
                    <label class="upload-field">ملف داعم PDF (اختياري)<input type="file" name="certificate_file" accept="application/pdf,.pdf"></label>
                </div>
                <div class="wizard-actions"><button class="secondary-button" type="button" x-show="step > 1" @click="step--">السابق</button><span class="wizard-action-spacer"></span><button class="primary-action" type="button" x-show="step < 3" @click="nextStep">متابعة <span>←</span></button><button class="primary-action" type="submit" x-show="step === 3">اعتماد وإصدار <span>✓</span></button></div>
                <div class="form-feedback wizard-feedback" x-show="message" x-transition role="status" x-text="message"></div>
            </form>
        </section>
        <aside class="wizard-aside"><div class="aside-ornament">⌑</div><span class="aside-kicker">سجل الجامعة</span><h2>كل إصدار<br>له أثر موثوق.</h2><p>راجع البيانات كما ستظهر في الوثيقة النهائية. الشهادة لا تصبح نافذة إلا بعد اعتمادها.</p><div class="aside-rule"></div><div class="aside-meta"><span>جهة الإصدار</span><strong>جامعة العلوم الحديثة</strong></div><div class="aside-meta"><span>نوع التوثيق</span><strong>بصمة رقمية + سجل مؤسسي</strong></div><span class="aside-index">UMS / 2026</span></aside>
    </div>
</div>
@endsection
