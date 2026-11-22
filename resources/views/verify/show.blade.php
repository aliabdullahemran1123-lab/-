@extends('layouts.portal')

@section('title', 'التحقق من شهادة')

@section('content')
{{-- نصوص الحالة موحدة لواجهة البحث ونتائج التحقق المختلفة. --}}
@php
    $stateCopy = [
        'search' => ['title' => 'تحقق من شهادة أكاديمية', 'description' => 'أدخل معرّف الشهادة لمعرفة حالتها الحالية.', 'symbol' => '⌗', 'label' => 'بحث'],
        'valid' => ['title' => 'الشهادة موثّقة وسارية', 'description' => 'تطابقت بصمة الملف مع سجل الجامعة.', 'symbol' => '✓', 'label' => 'سارية'],
        'revoked' => ['title' => 'الشهادة ملغاة', 'description' => 'هذه الشهادة لم تعد سارية وفق سجل الجامعة.', 'symbol' => '!', 'label' => 'ملغاة'],
        'pending' => ['title' => 'الشهادة بانتظار التوثيق', 'description' => 'تم تسجيل الإصدار، ولم يكتمل توثيقها على الشبكة بعد.', 'symbol' => '◷', 'label' => 'قيد التوثيق'],
        'integrity-error' => ['title' => 'تعذر تأكيد سلامة الملف', 'description' => 'لم تطابق بصمة الملف الحالي البصمة المحفوظة في سجل الجامعة.', 'symbol' => '!', 'label' => 'تعذر التأكيد'],
        'not-found' => ['title' => 'لم يتم العثور على الشهادة', 'description' => 'تحقق من رمز الشهادة أو أعد مسح رمز QR الموجود على الوثيقة.', 'symbol' => '?', 'label' => 'غير موجودة'],
    ][$state];
@endphp
{{-- تعرض النتيجة السجل عند توفره، وتتيح إعادة البحث برمز آخر. --}}
<div class="public-verify-page">
    <div class="verify-backdrop-mark" aria-hidden="true">ع</div>
    <div class="verify-page-top"><span class="verify-page-code"><img class="verify-logo-mark" src="{{ asset('images/verixa-mark.svg') }}" alt=""> VERIXA / PUBLIC CHECK</span><span class="verify-page-university">جامعة العلوم الحديثة</span></div>
    <div class="verify-content">
        <div class="verify-emblem"><span class="verify-emblem-ring"></span><span class="verify-emblem-inner {{ 'emblem-' . $state }}">{{ $stateCopy['symbol'] }}</span><i></i><b></b></div>
        <span class="verify-eyebrow">نتيجة التحقق الأكاديمي</span>
        <h1 class="verify-result-title">{{ $stateCopy['title'] }}</h1>
        <p class="verify-result-description">{{ $stateCopy['description'] }}</p>
        @if ($certificate && in_array($state, ['valid', 'revoked', 'pending'], true))
            <section class="verified-record">
                <div class="verified-record-top"><span>بيانات الشهادة</span><span class="verified-record-state state-{{ $state }}"><i></i>{{ $stateCopy['label'] }}</span></div>
                <div class="verified-record-fields"><div><small>المؤهل</small><strong>{{ $certificate->degree }}</strong></div><div><small>التخصص</small><strong>{{ $certificate->major }}</strong></div><div><small>الجهة المصدرة</small><strong>جامعة العلوم الحديثة</strong></div><div><small>تاريخ الإصدار</small><strong>{{ $certificate->issued_at->format('d/m/Y') }}</strong></div></div>
                <div class="verified-record-id"><span>معرّف الشهادة</span><code>{{ $certificate->certificate_number }}</code></div>
            </section>
        @elseif ($state === 'not-found')
            <div class="not-found-mark">لم يطابق الرمز أي سجل جامعي.</div>
        @endif
        <form class="verify-another" action="{{ route('verify.show') }}" method="get"><label for="certificate-code">{{ $state === 'search' ? 'معرّف الشهادة' : 'تحقق من شهادة أخرى' }}</label><div><input id="certificate-code" name="code" value="{{ $state === 'search' ? $code : '' }}" placeholder="VX-2026-XXXXXXXXXX" autocomplete="off" required><button type="submit" aria-label="بحث">←</button></div></form>
        <div class="public-privacy"><span>⌑</span> تعرض هذه الصفحة حالة الشهادة والبيانات اللازمة للتحقق فقط.</div>
    </div>
    <footer class="verify-page-footer"><span>VERIXA <i>×</i> جامعة العلوم الحديثة</span><span>سجل الشهادات الأكاديمية</span></footer>
</div>
@endsection
