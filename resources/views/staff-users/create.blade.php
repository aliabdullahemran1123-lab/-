@extends('layouts.portal')

@section('title', 'إضافة موظف')

@section('content')
<div class="workflow-page staff-user-form-page">
    <a class="back-link" href="{{ route('staff-users.index') }}"><span>→</span> العودة إلى المستخدمين</a>
    <header class="workflow-heading">
        <div>
            <div class="section-overline">إدارة النظام <span>· حساب جديد</span></div>
            <h1>إضافة حساب موظف</h1>
            <p>ينشأ الحساب كموظف تسجيل، وتُمنح له الصلاحيات المحددة فقط.</p>
        </div>
    </header>
    @if ($errors->any())
        <div class="form-feedback" role="alert"><strong>تعذر حفظ الحساب:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @include('staff-users.form', [
        'action' => route('staff-users.store'),
        'method' => 'POST',
        'staffUser' => null,
        'permissions' => $permissions,
        'selectedPermissions' => old('permissions', []),
    ])
</div>
@endsection
