@extends('layouts.portal')

@section('title', 'قائمة الطلاب')

@section('content')
<div class="workflow-page">
    <a class="back-link" href="{{ route('home') }}"><span>→</span> العودة إلى لوحة الجامعة</a>
    <header class="workflow-heading">
        <div>
            <div class="section-overline">إدارة الطلاب <span>· السجل</span></div>
            <h1>قائمة الطلاب</h1>
            <p>عرض الحسابات المسجلة وأرقامهم الأكاديمية وشهاداتهم المرتبطة.</p>
        </div>
        <a class="primary-action" href="{{ route('students.create') }}">إضافة طالب <span>＋</span></a>
    </header>

    @if (session('status'))
        <div class="form-feedback" role="status">{{ session('status') }}</div>
    @endif

    <div class="student-list-toolbar">
        <label class="search-field" x-data="{ search: '' }">
            <span>⌕</span>
            <input type="search" placeholder="ابحث بالاسم أو الرقم أو البريد" aria-label="البحث في الطلاب" x-model="search" @input="$el.closest('.workflow-page').querySelectorAll('[data-student-row]').forEach(row => row.hidden = !row.textContent.toLocaleLowerCase('ar').includes(search.toLocaleLowerCase('ar')))">
        </label>
        <span class="student-count">{{ $students->count() }} طالب مسجل</span>
    </div>

    <section class="student-list-table">
        <div class="student-list-head">
            <span>الطالب</span>
            <span>الرقم الأكاديمي</span>
            <span>البريد الجامعي</span>
            <span>سنة الالتحاق</span>
            <span>الشهادات</span>
            <span></span>
        </div>
        @forelse ($students as $student)
            <div class="student-list-row" data-student-row>
                <div class="student-person">
                    <span class="avatar">{{ mb_substr($student->name, 0, 1) }}</span>
                    <strong>{{ $student->name }}</strong>
                </div>
                <code dir="ltr">{{ $student->student_number ?? 'غير مسجل' }}</code>
                <span>{{ $student->email }}</span>
                <span>{{ $student->enrollment_year ?? 'غير مسجل' }}</span>
                <strong>{{ $student->certificates_count }}</strong>
                <a class="row-action" href="{{ route('certificates.create') }}?student_id={{ $student->id }}" aria-label="إصدار شهادة للطالب {{ $student->name }}">↗</a>
            </div>
        @empty
            <p class="empty-state">لا توجد حسابات طلاب مسجلة حتى الآن.</p>
        @endforelse
    </section>
</div>
@endsection
