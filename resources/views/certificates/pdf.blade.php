<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px; }
        body { direction: rtl; font-family: dejavusans, sans-serif; color: #111114; text-align: center; }
        .frame { border: 2px solid #f5c400; padding: 34px 46px; height: 455px; position: relative; }
        .university-logo { display: block; width: 72px; height: 102px; margin: 0 auto 8px; }
        .university { color: #111114; font-size: 15px; }
        .english { color: #73737a; font-size: 9px; direction: ltr; margin-top: 5px; }
        .rule { border-top: 1px solid #e3e3e6; margin: 23px 0; }
        .label { color: #725800; font-size: 14px; margin-top: 18px; }
        .verification-state { color: #725800; font-size: 10px; margin-top: 8px; }
        h1 { font-size: 29px; margin: 24px 0 16px; }
        .degree { color: #725800; font-size: 20px; margin: 14px 0; }
        .meta { color: #4c4c52; font-size: 11px; margin-top: 16px; }
        .serial { position: absolute; top: 20px; left: 22px; color: #73737a; font-size: 9px; direction: ltr; }
        .qr { position: absolute; bottom: 20px; left: 24px; width: 88px; height: 88px; }
        .qr svg { width: 88px; height: 88px; }
        .hash { position: absolute; bottom: 25px; right: 24px; color: #73737a; font-size: 8px; direction: ltr; }
        .signature { position: absolute; bottom: 39px; right: 43%; color: #4c4c52; font-size: 10px; }
    </style>
</head>
<body>
    {{-- قالب الطباعة: بيانات الشهادة ورمز QR وبصمة التحقق. --}}
    <main class="frame">
        <img class="university-logo" src="{{ public_path('images/ums-university-crest.png') }}" alt="شعار جامعة العلوم الحديثة">
        <div class="serial">{{ $certificate->certificate_number }}</div>
        <div class="university">جامعة العلوم الحديثة</div>
        <div class="english">MODERN SCIENCES UNIVERSITY</div>
        <div class="rule"></div>
        <div class="label">شهادة أكاديمية</div>
        <div class="verification-state">{{ $certificate->status === 'verified' ? 'موثقة على شبكة الجامعة' : 'نسخة غير موثقة - بانتظار اعتماد الشبكة' }}</div>
        <p>تشهد جامعة العلوم الحديثة بأن</p>
        <h1>{{ $certificate->student_name }}</h1>
        <p>قد أتم/أتمت متطلبات الحصول على درجة</p>
        <div class="degree">{{ $certificate->degree }} في {{ $certificate->major }}</div>
        <div class="meta">{{ $certificate->faculty }} | تاريخ التخرج: {{ $certificate->graduation_date->format('d/m/Y') }}</div>
        <div class="meta">التقدير: {{ $certificate->honors }}@if ($certificate->gpa) | المعدل: {{ $certificate->gpa }}@endif</div>
        <div class="signature">مسجّل الجامعة<br>{{ $certificate->issuer?->name ?? 'غير محدد' }}</div>
        <div class="qr">{!! $qrSvg !!}</div>
    </main>
</body>
</html>