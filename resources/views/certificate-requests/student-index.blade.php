@extends('layouts.portal')

@section('title', 'طلباتي')

@section('content')
<div class="workflow-page request-queue-page">
    <header class="workflow-heading">
        <div>
            <div class="section-overline">حساب الطالب <span>· متابعة الطلبات</span></div>
            <h1>طلبات التوثيق الخاصة بك</h1>
            <p>حالة الطلبات وملاحظات موظفي التوثيق محفوظة هنا في حسابك.</p>
        </div>
        <a class="primary-action" href="{{ route('certificate-requests.create') }}">طلب توثيق جديد <span>＋</span></a>
    </header>
    <div class="request-queue">
        @forelse ($requests as $certificateRequest)
            <article class="request-queue-card">
                <div class="request-queue-main">
                    <div class="request-card-top">
                        <span class="request-number">{{ $certificateRequest->request_number }}</span>
                        <span class="request-status status-{{ $certificateRequest->status }}">{{ $certificateRequest->statusLabel() }}</span>
                    </div>
                    <h2>{{ $certificateRequest->degree }} في {{ $certificateRequest->major }}</h2>
                    <p>{{ $certificateRequest->faculty }} · أُرسل {{ $certificateRequest->created_at->format('d/m/Y') }}</p>
                </div>
                <a class="primary-action request-open-action" href="{{ route('certificate-requests.show', $certificateRequest) }}">عرض التحديثات <span>←</span></a>
            </article>
        @empty
            <p class="empty-state">لا توجد طلبات توثيق بعد. ابدأ طلبًا جديدًا لإرسال الشهادة وكشف الدرجات للمراجعة.</p>
        @endforelse
    </div>
    {{ $requests->links() }}
</div>
@endsection
