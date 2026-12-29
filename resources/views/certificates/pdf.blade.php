<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 12px; }
        body { direction: rtl; font-family: dejavusans, sans-serif; color: #24211d; text-align: center; margin: 0; }
        .frame { border: 2px solid #b68a2f; padding: 7px; page-break-inside: avoid; }
        .inner-frame { border: 1px solid #79242c; padding: 12px 110px 12px 28px; position: relative; page-break-inside: avoid; }
        .certificate-content { page-break-inside: avoid; }
        .serial { position: absolute; top: 12px; left: 16px; color: #68635b; font-size: 9px; direction: ltr; }
        .university-logo { display: block; width: 48px; height: 67px; margin: 0 auto 3px; }
        .university { color: #211d18; font-size: 18px; font-weight: bold; }
        .english { color: #68635b; font-size: 9px; direction: ltr; margin-top: 4px; }
        .rule { border-top: 1px solid #b68a2f; margin: 9px 0 7px; }
        .label { color: #79242c; font-size: 14px; font-weight: bold; margin-top: 5px; }
        .verification-state { color: #706b62; font-size: 9px; margin-top: 5px; }
        .statement { font-size: 12px; margin: 9px 0 4px; }
        h1 { color: #211d18; font-size: 25px; margin: 5px 0 4px; }
        .degree { color: #79242c; font-size: 17px; font-weight: bold; margin: 5px 0 8px; }
        .details { border-collapse: collapse; margin: 0 auto; width: 88%; font-size: 10px; page-break-inside: avoid; }
        .details td { border-bottom: 1px solid #e8dfcd; padding: 4px 8px; text-align: right; }
        .details .field { color: #79242c; font-weight: bold; width: 18%; }
        .details .value { color: #302c27; width: 32%; }
        .footer { border-top: 1px solid #e8dfcd; margin-top: 38mm; padding-top: 7px; width: 100%; page-break-inside: avoid; }
        .signature { color: #4c4842; font-size: 10px; text-align: center; }
        .qr-panel { position: absolute; right: 15px; top: 220px; width: 86px; text-align: center; page-break-inside: avoid; }
        .qr { width: 78px; height: 78px; margin: 0 auto 2px; }
        .qr svg { width: 78px; height: 78px; }
        .qr-caption { color: #68635b; font-size: 8px; text-align: center; }
    </style>
</head>
<body>
    <main class="frame">
        <div class="inner-frame">
            <div class="serial">{{ $certificate->certificate_number }}</div>
            <aside class="qr-panel">
                <div class="qr">{!! $qrSvg !!}</div>
                <div class="qr-caption">امسح الرمز للتحقق</div>
            </aside>
            <section class="certificate-content">
                <img class="university-logo" src="{{ public_path('images/ums-university-crest.png') }}" alt="شعار جامعة العلوم الحديثة">
                <div class="university">جامعة العلوم الحديثة</div>
                <div class="english">MODERN SCIENCES UNIVERSITY</div>
                <div class="rule"></div>
                <div class="label">شهادة تخرج</div>
                <div class="verification-state">{{ $certificate->status === 'verified' ? 'موثقة على شبكة الجامعة' : 'نسخة غير موثقة - بانتظار اعتماد الشبكة' }}</div>
                <p class="statement">تشهد جامعة العلوم الحديثة بأن</p>
                <h1>{{ $certificate->student_name }}</h1>
                <p class="statement">قد حصل/حصلت على الدرجة العلمية</p>
                <div class="degree">{{ $certificate->degree }} في {{ $certificate->major }}</div>

                <table class="details">
                    <tbody>
                        <tr>
                            <td class="field">الكلية</td>
                            <td class="value">{{ $certificate->faculty }}</td>
                            <td class="field">تاريخ التخرج</td>
                            <td class="value">{{ $certificate->graduation_date->format('d/m/Y') }}</td>
                        </tr>
                        <tr>
                            <td class="field">التقدير</td>
                            <td class="value">{{ $certificate->honors }}</td>
                            <td class="field">المعدل</td>
                            <td class="value">{{ $certificate->gpa ?: 'غير محدد' }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="footer">
                    <div class="signature">مسجّل الجامعة<br>{{ $certificate->issuer?->name ?? 'غير محدد' }}</div>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
