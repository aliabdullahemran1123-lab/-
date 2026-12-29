<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111114">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/verixa-mark.svg') }}">
    <title>@yield('title', 'VERIXA') | جامعة العلوم الحديثة</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="portal-page">
    {{-- غلاف صفحات البوابة: الهوية والتنقل والحساب. --}}
    <header class="portal-header">
        <a class="brand" href="{{ route('home') }}" aria-label="نظام VERIXA الرئيسي">
            <span class="brand-logo-frame"><img class="brand-logo-image" src="{{ asset('images/ums-verixa-logo.png') }}" alt="شعار VERIXA"></span>
            <span class="brand-copy"><strong>نظام VERIXA</strong><small>جامعة العلوم الحديثة</small></span>
        </a>
        <nav class="portal-nav" aria-label="تنقل الصفحة">
            @if (auth()->user()?->role === 'student')
                <a href="{{ route('student.index') }}">شهاداتي</a>
                <a href="{{ route('certificate-requests.index') }}">طلباتي</a>
            @else
                @can('view-dashboard')<a href="{{ route('home') }}">لوحة الجامعة</a>@endcan
                @can('manage-certificate-requests')<a href="{{ route('certificate-requests.index') }}">طلبات التوثيق</a>@endcan
                @can('manage-students')<a href="{{ route('students.index') }}">الطلاب</a>@endcan
                @can('issue-certificates')<a href="{{ route('certificates.create') }}">إصدار شهادة</a>@endcan
                @can('manage-payments')<a href="{{ route('payments.settings') }}">الرسوم والدفع</a>@endcan
                @can('manage-staff-users')<a href="{{ route('staff-users.index') }}">المستخدمون</a>@endcan
            @endif
            <a href="{{ route('verify.show') }}">التحقق</a>
        </nav>
        @auth
            <form method="POST" action="{{ route('logout') }}" class="portal-logout">@csrf <span>{{ auth()->user()->name }}</span><button type="submit">تسجيل الخروج</button></form>
        @else
            <a class="portal-account" href="{{ route('login') }}"><span class="portal-account-dot">م</span><span>تسجيل الدخول</span><span aria-hidden="true">↗</span></a>
        @endauth
    </header>
    {{-- محتوى الصفحة يورّثه القالب عبر yield. --}}
    <main class="portal-content">@yield('content')</main>
    <footer class="portal-footer"><span>UMS <i>×</i> VERIXA · University of Modern Sciences</span><span>معرفة · إبداع · مستقبل أفضل</span></footer>
</body>
</html>
