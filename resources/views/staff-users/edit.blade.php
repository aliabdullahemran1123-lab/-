@extends('layouts.portal')

@section('title', 'إدارة حساب الموظف')

@section('content')
<div class="workflow-page staff-user-form-page">
    <a class="back-link" href="{{ route('staff-users.index') }}"><span>→</span> العودة إلى المستخدمين</a>
    <header class="workflow-heading">
        <div>
            <div class="section-overline">إدارة النظام <span>· تعديل الموظف</span></div>
            <h1>{{ $staffUser->name }}</h1>
            <p>عدّل بيانات الدخول وصلاحيات الوصول أو أوقف الحساب. لا يمكن إيقاف الحسابات أثناء استخدامه لتسجيل الدخول.</p>
        </div>
    </header>
    @if ($errors->any())
        <div class="form-feedback" role="alert"><strong>تعذر حفظ التعديلات:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @include('staff-users.form', [
        'action' => route('staff-users.update', $staffUser),
        'method' => 'PUT',
        'staffUser' => $staffUser,
        'permissions' => $permissions,
        'selectedPermissions' => old('permissions', array_keys($selectedPermissions)),
    ])
</div>
@endsection
