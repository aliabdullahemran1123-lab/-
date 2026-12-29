@extends('layouts.portal')

@section('title', 'تفاصيل طلب التوثيق')

@section('content')
@php($isStaff = auth()->user()->can('manage-certificate-requests'))
<div class="workflow-page request-detail-page">
    <a class="back-link" href="{{ route('certificate-requests.index') }}"><span>→</span> العودة إلى الطلبات</a>
    @if (session('status'))
        <div class="form-feedback" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="form-feedback" role="alert">{{ $errors->first() }}</div>
    @endif
    <header class="request-detail-heading">
        <div>
            <div class="section-overline">طلب توثيق <span>· {{ $certificateRequest->request_number }}</span></div>
            <h1>{{ $certificateRequest->student->name }}</h1>
            <p>{{ $certificateRequest->student->student_number }} · {{ $certificateRequest->degree }} في {{ $certificateRequest->major }}</p>
        </div>
        <span class="request-status status-{{ $certificateRequest->status }}">{{ $certificateRequest->statusLabel() }}</span>
    </header>

    <div class="request-detail-grid">
        <div class="request-detail-main">
            <section class="request-panel">
                <div class="student-section-heading"><div><span class="section-overline">بيانات أكاديمية</span><h2>تفاصيل المؤهل</h2></div></div>
                <dl class="request-academic-data">
                    <div><dt>الدرجة</dt><dd>{{ $certificateRequest->degree }}</dd></div>
                    <div><dt>الكلية</dt><dd>{{ $certificateRequest->faculty }}</dd></div>
                    <div><dt>التخصص</dt><dd>{{ $certificateRequest->major }}</dd></div>
                    <div><dt>المعدل</dt><dd>{{ $certificateRequest->gpa ?? 'غير مدخل' }}</dd></div>
                    <div><dt>تاريخ التخرج</dt><dd>{{ $certificateRequest->graduation_date->format('d/m/Y') }}</dd></div>
                    <div><dt>التقدير</dt><dd>{{ $certificateRequest->honors }}</dd></div>
                    @if ($isStaff)
                        <div><dt>البريد الجامعي</dt><dd>{{ $certificateRequest->student->email }}</dd></div>
                        <div><dt>مقدم الطلب</dt><dd>{{ $certificateRequest->submitter?->name ?? 'حساب محذوف' }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="request-panel">
                <div class="student-section-heading"><div><span class="section-overline">المستندات الخاصة</span><h2>مرفقات الطلب</h2></div><span class="student-count">{{ $certificateRequest->documents->count() }} ملف</span></div>
                <div class="request-document-list">
                    @foreach ($certificateRequest->documents as $document)
                        <a class="request-document-link" href="{{ route('certificate-requests.documents.download', $document) }}">
                            <span class="request-document-type">{{ ['certificate' => 'شهادة', 'transcript' => 'كشف درجات', 'supporting' => 'مرفق إضافي'][$document->document_type] ?? 'مرفق' }}</span>
                            <span>{{ $document->original_name }}</span>
                            <small>{{ number_format($document->size / 1024, 0) }} ك.ب</small>
                            <b>تنزيل ↓</b>
                        </a>
                    @endforeach
                </div>
            </section>

            <section class="request-panel">
                <div class="student-section-heading"><div><span class="section-overline">سجل الطلب</span><h2>التحديثات والملاحظات</h2></div></div>
                <ol class="request-timeline">
                    @forelse ($events as $event)
                        <li>
                            <span class="request-timeline-dot"></span>
                            <div>
                                <div class="request-event-heading">
                                    <strong>{{ $event->actor?->name ?? 'النظام' }}</strong>
                                    <time>{{ $event->created_at->format('d/m/Y H:i') }}</time>
                                </div>
                                @if ($event->from_status || $event->to_status)
                                    <span class="request-event-status">
                                        @if ($event->from_status)
                                            {{ \App\Models\CertificateRequest::statusLabelFor($event->from_status) }}
                                        @endif
                                        @if ($event->to_status)
                                            {{ $event->from_status ? ' ← ' : '' }}{{ \App\Models\CertificateRequest::statusLabelFor($event->to_status) }}
                                        @endif
                                    </span>
                                @endif
                                @if ($event->message)
                                    <p>{{ $event->message }}</p>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li><div><p>لم تسجل تحديثات بعد.</p></div></li>
                    @endforelse
                </ol>
                @if (auth()->user()->role === 'student' && $certificateRequest->status === \App\Models\CertificateRequest::STATUS_NEEDS_INFORMATION)
                    <form class="request-note-form" method="POST" action="{{ route('certificate-requests.notes', $certificateRequest) }}" enctype="multipart/form-data">
                        @csrf
                        <label class="request-field">إرسال المستند المطلوب أو ردّك
                            <textarea name="message" rows="3" maxlength="2000" required>{{ old('message') }}</textarea>
                        </label>
                        <label class="request-field">مستند داعم (اختياري، PDF أو صورة حتى 10 ميغابايت)
                            <input type="file" name="response_file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                        </label>
                        <button class="primary-action" type="submit">إرسال الرد <span>←</span></button>
                    </form>
                @elseif ($isStaff && ($certificateRequest->assigned_to === auth()->id() || auth()->user()->role === 'admin'))
                    <form class="request-note-form" method="POST" action="{{ route('certificate-requests.notes', $certificateRequest) }}">
                        @csrf
                        <label class="request-field">ملاحظة للفريق أو رسالة للطالب
                            <textarea name="message" rows="3" maxlength="2000" required>{{ old('message') }}</textarea>
                        </label>
                        <label class="request-field">تظهر إلى
                            <select name="visibility" required><option value="internal">فريق التوثيق فقط</option><option value="student">الطالب أيضًا</option></select>
                        </label>
                        <button class="secondary-button" type="submit">إضافة ملاحظة</button>
                    </form>
                @endif
            </section>
        </div>

        @if ($isStaff)
            <aside class="request-detail-aside">
                <section class="request-panel">
                    <span class="section-overline">إدارة المراجعة</span>
                    <h2>إسناد الطلب</h2>
                    <p class="request-assignee">{{ $certificateRequest->assignee?->name ?? 'لم يُسند لمراجع' }}</p>
                    @if (auth()->user()->role === 'admin' || ! $certificateRequest->assigned_to || (int) $certificateRequest->assigned_to === (int) auth()->id())
                        <form method="POST" action="{{ route('certificate-requests.assign', $certificateRequest) }}">
                            @csrf
                            @if (auth()->user()->role === 'admin')
                                <label class="request-field">المراجع
                                    <select name="assigned_to"><option value="">غير مسند</option>@foreach ($reviewers as $reviewer)<option value="{{ $reviewer->id }}" @selected($certificateRequest->assigned_to === $reviewer->id)>{{ $reviewer->name }}</option>@endforeach</select>
                                </label>
                            @endif
                            <button class="secondary-button" type="submit">{{ auth()->user()->role === 'admin' ? 'حفظ الإسناد' : 'استلام للمراجعة' }}</button>
                        </form>
                    @endif
                </section>

                @if ($certificateRequest->assigned_to === auth()->id() || auth()->user()->role === 'admin')
                    @if ($allowedTransitions)
                        <section class="request-panel">
                            <span class="section-overline">قرار المراجعة</span>
                            <h2>تحديث حالة الطلب</h2>
                            <form class="request-note-form" method="POST" action="{{ route('certificate-requests.status', $certificateRequest) }}">
                                @csrf
                                <label class="request-field">الحالة الجديدة
                                    <select name="status" required>
                                        @foreach ($allowedTransitions as $nextStatus)
                                            <option value="{{ $nextStatus }}">{{ \App\Models\CertificateRequest::statusLabelFor($nextStatus) }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="request-field">الرسالة الظاهرة للطالب (مطلوبة عند طلب الاستكمال)
                                    <textarea name="message" rows="3" maxlength="2000"></textarea>
                                </label>
                                <label class="check-label"><input type="checkbox" name="visible_to_student" value="1" checked><span class="check-box"></span> إظهار القرار للطالب</label>
                                <button class="primary-action" type="submit">حفظ الحالة <span>✓</span></button>
                            </form>
                        </section>
                    @endif
                    @if ($certificateRequest->status === \App\Models\CertificateRequest::STATUS_APPROVED && ! $certificateRequest->certificate_id && auth()->user()->can('issue-certificates'))
                        <section class="request-panel">
                            <span class="section-overline">اكتملت المراجعة</span>
                            <h2>إصدار الشهادة</h2>
                            <p>سيُنشأ PDF الشهادة المرتبط بحساب الطالب ورمز تحقق عام. يبقى كشف الدرجات الأصلي مرفقًا خاصًا للمراجعة.</p>
                            <form method="POST" action="{{ route('certificate-requests.issue', $certificateRequest) }}">
                                @csrf
                                <button class="primary-action" type="submit">إصدار الشهادة <span>✓</span></button>
                            </form>
                        </section>
                    @endif
                @endif
            </aside>
        @endif
    </div>

    @if ($certificateRequest->certificate)
        <section class="request-issued-banner">
            <div><strong>تم إصدار الشهادة</strong><span>{{ $certificateRequest->certificate->certificate_number }}</span></div>
            <a class="primary-action" href="{{ route('certificates.show', $certificateRequest->certificate->certificate_number) }}">فتح الشهادة <span>←</span></a>
        </section>
    @endif
</div>
@endsection
