@extends('layouts.portal')

@section('title', 'المستخدمون والصلاحيات')

@section('content')
<div class="workflow-page staff-users-page">
    <header class="workflow-heading">
        <div>
            <div class="section-overline">إدارة النظام <span>· الموظفون</span></div>
            <h1>المستخدمون والصلاحيات</h1>
            <p>أنشئ حسابات الموظفين، وحدد وصول كل موظف إلى وحدات النظام. حسابات المدير لا تُدار من هذه الصفحة.</p>
        </div>
        <a class="primary-action" href="{{ route('staff-users.create') }}">إضافة موظف <span>＋</span></a>
    </header>

    @if (session('status'))
        <div class="form-feedback" role="status">{{ session('status') }}</div>
    @endif
    <form class="staff-user-search" method="GET" action="{{ route('staff-users.index') }}">
        <label class="request-field">ابحث بالاسم أو البريد الإلكتروني
            <input name="q" value="{{ $search }}" placeholder="اسم الموظف أو بريده">
        </label>
        <button class="secondary-button" type="submit">بحث</button>
    </form>

    <div class="staff-user-list">
        @forelse ($users as $staffUser)
            <article class="staff-user-card">
                <div class="staff-user-main">
                    <div class="staff-user-name-line">
                        <div class="staff-user-avatar">{{ mb_substr($staffUser->name, 0, 1) }}</div>
                        <div><h2>{{ $staffUser->name }}</h2><p>{{ $staffUser->email }}</p></div>
                        <span class="staff-account-status {{ $staffUser->is_active ? 'is-active' : 'is-suspended' }}">{{ $staffUser->is_active ? 'نشط' : 'موقوف' }}</span>
                    </div>
                    <div class="staff-permission-list">
                        @foreach ($staffUser->staffPermissionLabels() as $label)
                            <span>{{ $label }}</span>
                        @endforeach
                    </div>
                    <small class="staff-user-meta">طلبات التوثيق المقدمة للطلاب: {{ $staffUser->submitted_certificate_requests_count }} · أُنشئ {{ $staffUser->created_at->format('d/m/Y') }}</small>
                </div>
                <a class="secondary-button" href="{{ route('staff-users.edit', $staffUser) }}">إدارة الحساب</a>
            </article>
        @empty
            <p class="empty-state">لا توجد حسابات موظفين تطابق البحث. يمكنك إنشاء حساب من زر «إضافة موظف».</p>
        @endforelse
    </div>
    {{ $users->links() }}
</div>
@endsection
