<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f3ff">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/verixa-mark.svg') }}">
    <title>@yield('title', 'الدخول') | VERIXA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-shell">
    {{-- تخطيط المصادقة: النموذج في جهة والهوية البصرية في الأخرى. --}}
    <main class="auth-layout">
        <section class="auth-form-side">
            <a class="brand auth-brand" href="{{ route('home') }}" aria-label="VERIXA الرئيسية">
                <img class="brand-logo-mark" src="{{ asset('images/verixa-mark.svg') }}" alt="">
                <span class="brand-copy"><strong>VERIXA</strong><small>سجل الشهادات</small></span>
            </a>
            <div class="auth-form-wrap">@yield('content')</div>
            <footer class="auth-footer"><span>جامعة العلوم الحديثة</span><span>نظام التوثيق الأكاديمي</span></footer>
        </section>
        <aside class="auth-art-side" aria-label="هوية VERIXA الأكاديمية">
            <div class="auth-art-center">
                <img class="auth-full-logo" src="{{ asset('images/verixa-logo.svg') }}" alt="VERIXA، توثيق الشهادات والهوية الأكاديمية الرقمية">
            </div>
            <div class="auth-art-copy"><span class="auth-kicker">جامعة العلوم الحديثة</span><p>نظام لإصدار الشهادات الأكاديمية وحفظها والتحقق منها.</p></div>
        </aside>
    </main>
</body>
</html>
