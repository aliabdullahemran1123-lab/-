<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111114">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/verixa-mark.svg') }}">
    <title>@yield('title', 'الدخول') | VERIXA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-shell">
    {{-- تخطيط المصادقة: النموذج في جهة والهوية البصرية في الأخرى. --}}
    <main class="auth-layout">
        <section class="auth-form-side">
            <a class="brand auth-brand" href="{{ route('home') }}" aria-label="نظام VERIXA الرئيسي">
                <span class="brand-logo-frame auth-brand-logo-frame"><img class="brand-logo-image" src="{{ asset('images/ums-verixa-logo.png') }}" alt="شعار VERIXA"></span>
            </a>
            <div class="auth-form-wrap">@yield('content')</div>
        </section>
        <aside class="auth-art-side" aria-label="هوية جامعة العلوم الحديثة وVERIXA">
            <div class="auth-art-center">
                <img class="auth-full-logo" src="{{ asset('images/ums-verixa-logo.png') }}" alt="شعار VERIXA الذهبي والأحمر">
            </div>
        </aside>
    </main>
</body>
</html>
