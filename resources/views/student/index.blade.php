@extends('layouts.portal')

@section('title', 'شهاداتي')

@section('content')
{{-- ملخص حساب الطالب وقائمة الشهادات المرتبطة به. --}}
<div class="student-page">
    <div class="student-hero"><div class="student-hero-copy"><span class="auth-step">المساحة الأكاديمية <i></i> سجل شخصي</span><h1>شهاداتك،<br><em>في متناولك.</em></h1><p>كل مؤهلاتك الصادرة من جامعة العلوم الحديثة في مكان واحد.</p></div><div class="student-hero-art"><div class="student-orbit orbit-s1"></div><div class="student-orbit orbit-s2"></div><div class="student-orbit orbit-s3"></div><span class="student-hero-glyph">ع</span><span class="student-hero-tag">ACADEMIC<br>ARCHIVE</span></div><div class="student-greeting"><span class="student-avatar tone-lilac">{{ mb_substr($student->name, 0, 1) }}</span><span><small>مرحبًا بعودتك</small><strong>{{ $student->name }}</strong></span></div></div>
    <div class="student-summary"><div><span>الشهادات الصادرة</span><strong>{{ $certificates->count() }}</strong></div><div><span>آخر مؤهل</span><strong>{{ $certificates->first()?->degree ?? 'لا توجد شهادات بعد' }}</strong></div><div><span>الرقم الأكاديمي</span><strong class="student-id">{{ $student->student_number }}</strong></div></div>
    <section class="student-requests">
        <div class="student-section-heading">
            <div><span class="section-overline">متابعة من حسابك</span><h2>طلبات التوثيق</h2></div>
            <div class="student-request-actions">
                <a class="text-action" href="{{ route('certificate-requests.index') }}">كل الطلبات <span>←</span></a>
                <a class="primary-action" href="{{ route('certificate-requests.create') }}">طلب توثيق جديد <span>＋</span></a>
            </div>
        </div>
        @forelse ($studentRequests as $certificateRequest)
            <a class="student-request-row" href="{{ route('certificate-requests.show', $certificateRequest) }}">
                <span class="student-request-copy"><strong>{{ $certificateRequest->degree }} في {{ $certificateRequest->major }}</strong><small>{{ $certificateRequest->request_number }} · {{ $certificateRequest->created_at->format('d/m/Y') }}</small></span>
                <span class="request-status status-{{ $certificateRequest->status }}">{{ $certificateRequest->statusLabel() }}</span>
                <span class="certificate-open">↗</span>
            </a>
        @empty
            <p class="empty-state">لا توجد طلبات توثيق حتى الآن. أرسل الشهادة وكشف الدرجات للمراجعة من حسابك.</p>
        @endforelse
    </section>
    <section class="student-certificates"><div class="student-section-heading"><div><span class="section-overline">ملفك الأكاديمي</span><h2>الشهادات</h2></div><span class="student-count">{{ $certificates->count() }} وثيقة</span></div>
        @forelse ($certificates as $certificate)
            <a class="student-certificate-row" href="{{ route('certificates.show', ['certificate' => $certificate->certificate_number]) }}">
                <span class="certificate-thumb"><span class="thumb-seal">ع</span><span class="thumb-lines"><i></i><i></i><i></i></span><span class="thumb-qr">▦</span></span>
                <span class="student-cert-copy"><small>{{ $certificate->faculty }}</small><strong>{{ $certificate->degree }} في {{ $certificate->major }}</strong><span>تاريخ الإصدار: {{ $certificate->issued_at->format('d/m/Y') }}</span></span>
                @if ($certificate->paymentRecord?->isUnlocked())
                    <span class="student-cert-state"><i></i> متاحة للدفع والعرض</span>
                @else
                    <span class="student-cert-state cert-pending"><i></i> تتطلب دفعة {{ $certificate->paymentRecord?->required_percentage ?? 70 }}%</span>
                @endif
                <span class="certificate-open">↗</span>
            </a>
        @empty
            <p class="empty-state">لا توجد شهادات مرتبطة بحسابك حتى الآن. إذا صدرت لك شهادة، تأكد من استخدام البريد والرقم الأكاديمي المسجلين لدى الجامعة.</p>
        @endforelse
    </section>
    <section class="student-share"><div class="share-qr"><i></i><i></i><i></i><b></b><span></span></div><div><span class="section-overline">تحقق آمن</span><h2>شارك إثباتًا، لا بياناتك.</h2><p>يمكن التحقق من صلاحية أي شهادة عبر رمزها دون إظهار بيانات إضافية.</p></div><a href="{{ route('verify.show') }}" class="text-action">صفحة التحقق <span>←</span></a></section>
</div>
@endsection
