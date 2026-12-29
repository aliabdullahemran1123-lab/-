@extends('layouts.portal')

@section('title', 'تفاصيل الشهادة')

@section('content')
<div class="certificate-detail-page">
    <a class="back-link" href="{{ auth()->user()->role === 'student' ? route('student.index') : route('home') }}">
        <span>→</span> {{ auth()->user()->role === 'student' ? 'العودة إلى شهاداتي' : 'العودة إلى سجل الجامعة' }}
    </a>
    <div class="detail-heading">
        <div>
            <div class="section-overline">سجل الشهادة <span>· {{ $certificate->certificate_number }}</span></div>
            <h1>{{ $certificate->degree }} في {{ $certificate->major }}</h1>
            <p>{{ $certificate->faculty }}</p>
        </div>
        <span class="detail-state"><i></i> {{ $certificate->status === 'verified' ? 'موثّقة' : 'بانتظار التوثيق' }}</span>
    </div>
    @if (auth()->user()->role === 'student' && ! $certificateUnlocked)
        <section class="payment-gate" aria-labelledby="payment-gate-title">
            <div class="payment-gate-mark">⌑</div>
            <div class="payment-gate-copy">
                <span class="section-overline">دفعة الشهادة الجديدة</span>
                <h2 id="payment-gate-title">لا يمكن عرض أو تنزيل هذه الشهادة قبل اكتمال الدفعة المطلوبة.</h2>
                <p>النسبة المطلوبة حاليًا {{ $paymentRecord->required_percentage }}% من رسوم الشهادة. كل شهادة لها دفعة مستقلة ولا تُحتسب كشهادة أخرى.</p>
            </div>
            <dl class="payment-gate-summary">
                <div><dt>رسوم الشهادة</dt><dd>{{ number_format((float) $paymentRecord->fee_amount, 2) }} ر.س</dd></div>
                <div><dt>المسدد</dt><dd>{{ number_format((float) $paymentRecord->paid_amount, 2) }} ر.س</dd></div>
                <div><dt>المتبقي للتحرير</dt><dd>{{ number_format(max(0, ((float) $paymentRecord->fee_amount * $paymentRecord->required_percentage / 100) - (float) $paymentRecord->paid_amount), 2) }} ر.س</dd></div>
            </dl>
            @if (session('status'))
                <div class="form-feedback" role="status">{{ session('status') }}</div>
            @endif
            <form method="POST" action="{{ route('certificates.payment.pay', $certificate->certificate_number) }}" class="payment-form">
                @csrf
                <label>وسيلة الدفع
                    <select name="provider" required>
                        <option value="jeeb">محفظة جيب</option>
                        <option value="haseeb">محفظة حاسبي كريمي</option>
                        <option value="card">بطاقة دفع</option>
                        <option value="bank">تحويل مصرفي</option>
                    </select>
                </label>
                <label>المبلغ
                    <input name="amount" type="number" min="1" step="0.01" value="{{ number_format((float) max(0, ((float) $paymentRecord->fee_amount * $paymentRecord->required_percentage / 100) - (float) $paymentRecord->paid_amount), 2, '.', '') }}" required>
                </label>
                <button class="primary-action form-submit" type="submit">تأكيد الدفع <span>✓</span></button>
            </form>
            <p class="payment-info-note">يُسجل الإجراء في النظام ولا يرسل إلى مزود دفع خارجي.</p>
        </section>
    @else
    <div class="certificate-detail-grid">
        <section class="certificate-preview-panel">
            <div class="preview-toolbar"><span>معاينة بيانات الوثيقة</span><span>PDF / A4</span></div>
            <article class="full-certificate">
                <div class="full-cert-frame">
                    <div class="full-cert-top">
                        <span class="full-cert-seal">ع</span>
                        <span>جامعة العلوم الحديثة<small>MODERN SCIENCES UNIVERSITY</small></span>
                        <span class="full-cert-serial">{{ $certificate->certificate_number }}</span>
                    </div>
                    <div class="full-cert-rule"></div>
                    <span class="full-cert-label">شهادة أكاديمية</span>
                    <span class="full-cert-subtitle">تشهد جامعة العلوم الحديثة بأن</span>
                    <strong class="full-cert-name">{{ $certificate->student_name }}</strong>
                    <span class="full-cert-copy">قد أتم/أتمت متطلبات الحصول على درجة</span>
                    <strong class="full-cert-degree">{{ $certificate->degree }} في {{ $certificate->major }}</strong>
                    <span class="full-cert-copy">وذلك بعد استيفاء جميع المتطلبات الأكاديمية.</span>
                    <div class="full-cert-bottom">
                        <span class="signature-line">مسجّل الجامعة<br><strong>{{ $certificate->issuer?->name ?? 'غير محدد' }}</strong></span>
                        <span class="full-cert-stamp">{{ $certificate->status === 'verified' ? 'موثقة' : 'قيد التوثيق' }}</span>
                        <span class="full-cert-qr">{!! $qrSvg !!}<small>امسح للتحقق</small></span>
                    </div>
                </div>
            </article>
            <a class="download-button" href="{{ route('certificates.download', ['certificate' => $certificate->certificate_number]) }}">
                <span>↓</span> تنزيل ملف PDF
            </a>
        </section>
        <aside class="detail-side">
            <section class="detail-card">
                <span class="section-overline">بيانات المؤهل</span>
                <dl class="detail-list">
                    <div><dt>اسم الخريج</dt><dd>{{ $certificate->student_name }}</dd></div>
                    <div><dt>الرقم الأكاديمي</dt><dd class="detail-mono">{{ $certificate->student_number }}</dd></div>
                    <div><dt>الدرجة</dt><dd>{{ $certificate->degree }}</dd></div>
                    <div><dt>التخصص</dt><dd>{{ $certificate->major }}</dd></div>
                    <div><dt>الكلية</dt><dd>{{ $certificate->faculty }}</dd></div>
                    <div><dt>تاريخ التخرج</dt><dd>{{ $certificate->graduation_date->format('d/m/Y') }}</dd></div>
                </dl>
            </section>
            <section class="integrity-card">
                <span class="integrity-mark">✓</span>
                <div><strong>بصمة الملف</strong><p>تُستخدم لمقارنة الملف مع السجل.</p></div>
                <code>SHA-256 / {{ substr($certificate->file_hash, 0, 12) }}…</code>
                <span class="integrity-link">{{ $certificate->status === 'verified' ? 'موثّقة على الشبكة' : 'بانتظار ربط الشبكة' }}</span>
            </section>
            <section class="integrity-card crypto-card">
                <span class="integrity-mark">⌑</span>
                <div><strong>البصمة والتشفير</strong><p>SHA-256 تكشف أي تغيير في ملف الشهادة.</p></div>
                <code>{{ $certificate->file_hash }}</code>
                <dl class="detail-list">
                    <div><dt>خوارزمية البصمة</dt><dd>SHA-256</dd></div>
                    <div><dt>تشفير ملف PDF</dt><dd>غير مفعّل</dd></div>
                </dl>
                <span class="integrity-link">يُحفظ الملف في مساحة تخزين خاصة ولا يُنشر مباشرة.</span>
            </section>
            @if ($certificate->blockchain_transaction_id)
                <section class="integrity-card">
                    <span class="integrity-mark">⛓</span>
                    <div>
                        <strong>{{ $blockchainDetails ? 'توثيق EVM المحلي' : 'معرّف معاملة بلوك تشين' }}</strong>
                        <p>{{ $blockchainDetails['network'] ?? 'بيانات شبكة تاريخية دون تفاصيل إضافية.' }}</p>
                    </div>
                    <code>{{ $certificate->blockchain_transaction_id }}</code>
                    <dl class="detail-list">
                        @if (isset($blockchainDetails['chain_id']))
                            <div><dt>معرّف الشبكة</dt><dd>{{ $blockchainDetails['chain_id'] }}</dd></div>
                        @endif
                        @if (isset($blockchainDetails['block_number']))
                            <div><dt>رقم الكتلة</dt><dd>{{ $blockchainDetails['block_number'] }}</dd></div>
                        @endif
                        @if (isset($blockchainDetails['contract_address']))
                            <div><dt>عنوان العقد</dt><dd class="detail-mono">{{ $blockchainDetails['contract_address'] }}</dd></div>
                        @endif
                        @if (isset($blockchainDetails['anchored_at']))
                            <div><dt>وقت التسجيل</dt><dd>{{ $blockchainDetails['anchored_at'] }}</dd></div>
                        @endif
                    </dl>
                    <span class="integrity-link">
                        {{ $blockchainDetails ? 'معاملة شبكة VERIXA المحلية · لا يوجد مستكشف عام' : 'معرّف معاملة محفوظ من تسجيل سابق' }}
                    </span>
                </section>
            @endif
            @if (session('status'))
                <div class="form-feedback" role="status">{{ session('status') }}</div>
            @endif
            @if (auth()->user()->can('issue-certificates') && $certificate->status === 'pending_verification')
                <form method="POST" action="{{ route('certificates.anchor', $certificate->certificate_number) }}">
                    @csrf
                    <button class="primary-action form-submit" type="submit">إعادة محاولة توثيق الشبكة</button>
                </form>
            @endif
            @if (auth()->user()->can('manage-payments') && $paymentRecord)
                <section class="integrity-card">
                    <span class="integrity-mark">₪</span>
                    <div><strong>رسوم الشهادة</strong><p>{{ $paymentRecord->isUnlocked() ? 'الشهادة متاحة للطالب' : 'الشهادة مقفلة لحساب الطالب' }}</p></div>
                    <code>{{ number_format((float) $paymentRecord->paid_amount, 2) }} / {{ number_format((float) $paymentRecord->fee_amount, 2) }}</code>
                    <dl class="detail-list">
                        <div><dt>نسبة التحرير</dt><dd>{{ $paymentRecord->required_percentage }}%</dd></div>
                        <div><dt>حالة الدفع</dt><dd>{{ $paymentRecord->status }}</dd></div>
                    </dl>
                    @if ($paymentRecord->status === 'manual_unlocked')
                        <form method="POST" action="{{ route('certificates.payment.revoke', $certificate->certificate_number) }}">
                            @csrf
                            <button class="secondary-button" type="submit">إلغاء الفتح اليدوي</button>
                        </form>
                    @elseif (($paymentRecord->status !== 'paid') && $paymentRecord->required_percentage)
                        <form method="POST" action="{{ route('certificates.payment.unlock', $certificate->certificate_number) }}" class="manual-unlock-form">
                            @csrf
                            <label>سبب الفتح اليدوي
                                <input name="reason" type="text" required minlength="5" maxlength="255" placeholder="مثال: إعفاء أكاديمي موثق">
                            </label>
                            <button class="primary-action form-submit" type="submit">فتح الشهادة يدويًا</button>
                        </form>
                    @endif
                </section>
            @endif
            <div class="detail-private-note">
                <span>⌑</span> هذه الصفحة خاصة بحساب الطالب. استخدم صفحة التحقق العامة لمشاركة حالة الشهادة فقط.
            </div>
        </aside>
    </div>
    @endif
</div>
@endsection
