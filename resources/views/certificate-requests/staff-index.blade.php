@extends('layouts.portal')

@section('title', 'طلبات التوثيق')

@section('content')
<div class="workflow-page request-queue-page">
    <header class="workflow-heading">
        <div>
            <div class="section-overline">إدارة السجل <span>· مراجعة الطلبات</span></div>
            <h1>طلبات توثيق الشهادات</h1>
            <p>استعرض الطلبات، أسندها للمراجعين، وتابع سجل القرارات والملاحظات.</p>
        </div>
        <a class="primary-action" href="{{ route('certificate-requests.create') }}">إنشاء طلب لطالب <span>＋</span></a>
    </header>

    @if (session('status'))
        <div class="form-feedback" role="status">{{ session('status') }}</div>
    @endif
    <form class="request-filters" method="GET" action="{{ route('certificate-requests.index') }}">
        <label class="request-field">بحث برقم الطلب أو الطالب
            <input name="q" value="{{ $search }}" placeholder="VXR-… أو الرقم الأكاديمي">
        </label>
        <label class="request-field">الحالة
            <select name="status">
                <option value="">كل الحالات</option>
                @foreach ([
                    'submitted' => 'تم استلام الطلب',
                    'under_review' => 'قيد المراجعة',
                    'needs_information' => 'بانتظار الاستكمال',
                    'approved' => 'معتمد وجاهز للإصدار',
                    'rejected' => 'مرفوض',
                    'issued' => 'تم إصدار الشهادة',
                ] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="secondary-button" type="submit">تصفية</button>
    </form>

    <div class="request-queue">
        @forelse ($requests as $certificateRequest)
            <article class="request-queue-card">
                <div class="request-queue-main">
                    <div class="request-card-top">
                        <span class="request-number">{{ $certificateRequest->request_number }}</span>
                        <span class="request-status status-{{ $certificateRequest->status }}">{{ $certificateRequest->statusLabel() }}</span>
                    </div>
                    <h2>{{ $certificateRequest->student->name }}</h2>
                    <p>{{ $certificateRequest->student->student_number }} · {{ $certificateRequest->degree }} في {{ $certificateRequest->major }}</p>
                    <div class="request-card-meta">
                        <span>أُرسل {{ $certificateRequest->created_at->format('d/m/Y H:i') }}</span>
                        <span>المراجع: {{ $certificateRequest->assignee?->name ?? 'غير مسند' }}</span>
                    </div>
                </div>
                <a class="primary-action request-open-action" href="{{ route('certificate-requests.show', $certificateRequest) }}">فتح الطلب <span>←</span></a>
            </article>
        @empty
            <p class="empty-state">لا توجد طلبات تطابق عوامل التصفية.</p>
        @endforelse
    </div>
    {{ $requests->links() }}
</div>
@endsection
