@extends('layouts.portal')

@section('title', 'إعدادات الرسوم والدفع')

@section('content')
<div class="workflow-page">
    <a class="back-link" href="{{ route('home') }}"><span>→</span> العودة إلى لوحة الجامعة</a>
    <header class="workflow-heading">
        <div>
            <div class="section-overline">المالية الأكاديمية</div>
            <h1>إدارة رسوم الشهادات والدفع</h1>
            <p>حدّد نسبة التحرير، ورسوم كل شهادة، واسمح بالفتح اليدوي الاستثنائي.</p>
        </div>
        <span class="workflow-code">VERIXA / PAYMENT DEMO</span>
    </header>

    @if (session('status'))
        <div class="form-feedback" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="form-feedback" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="wizard-layout">
        <section class="wizard-main">
            <form method="POST" action="{{ route('payments.settings.update') }}" class="payment-settings-form">
                @csrf
                <label>رسوم الشهادة الجديدة
                    <input name="default_certificate_fee" type="number" min="1" step="0.01" value="{{ $settings->default_certificate_fee }}" required>
                </label>
                <label>نسبة السداد المطلوبة لفتح الشهادة
                    <input name="required_percentage" type="number" min="1" max="100" value="{{ $settings->required_percentage }}" required>
                </label>
                <label class="check-label consent-label">
                    <input name="manual_unlock_enabled" type="checkbox" value="1" @checked($settings->manual_unlock_enabled)>
                    <span class="check-box"></span>
                    السماح للموظف بفتح الشهادة يدويًا مع تسجيل السبب
                </label>
                <button class="primary-action" type="submit">حفظ إعدادات الدفع</button>
            </form>

            <div class="payment-records">
                <div class="form-section-title"><span>02</span><div><h2>سجل دفعات الشهادات</h2><p>كل شهادة لها رسم ودفع مستقل ولا تُجمع بأخرى.</p></div></div>
                @forelse ($paymentRecords as $record)
                    <article class="payment-record-row">
                        <div><strong>{{ $record->certificate?->certificate_number }}</strong><small>{{ $record->certificate?->student_name }}</small></div>
                        <div><span>المسدد</span><strong>{{ number_format((float) $record->paid_amount, 2) }} / {{ number_format((float) $record->fee_amount, 2) }}</strong></div>
                        <div><span>النسبة</span><strong>{{ $record->required_percentage }}%</strong></div>
                        <div><span>الحالة</span><strong>{{ $record->status }}</strong></div>
                        <a class="row-action" href="{{ route('certificates.show', $record->certificate?->certificate_number) }}" aria-label="عرض الشهادة والدفع">↗</a>
                    </article>
                @empty
                    <p class="empty-state">لا توجد دفعات مسجلة بعد.</p>
                @endforelse
            </div>
        </section>
        <aside class="wizard-aside">
            <div class="aside-ornament">₪</div>
            <span class="aside-kicker">نظام الدفع</span>
            <h2>سجل واحد.<br>وقاعدة موحدة.</h2>
            <p>يدعم النظام جيب، وحاسب كريمي، والبطاقات والتحويلات ضمن سجل الجامعة.</p>
            <div class="aside-rule"></div>
            <div class="aside-meta"><span>النسبة الحالية</span><strong>{{ $settings->required_percentage }}%</strong></div>
            <div class="aside-meta"><span>الفتح اليدوي</span><strong>{{ $settings->manual_unlock_enabled ? 'مفعّل' : 'مقفل' }}</strong></div>
        </aside>
    </div>
</div>
@endsection
