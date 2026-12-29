<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111114">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/verixa-mark.svg') }}">
    <title>VERIXA | جامعة العلوم الحديثة</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="verixa-shell" x-data="verixaDashboard(@js($records))">
    {{-- القائمة الجانبية للتنقل وإجراءات حساب الجامعة. --}}
    <aside class="sidebar" :class="{ 'sidebar-open': menuOpen }">
        <a class="brand" href="#home" aria-label="نظام VERIXA الرئيسي">
            <span class="brand-logo-frame"><img class="brand-logo-image" src="{{ asset('images/ums-verixa-logo.png') }}" alt="شعار VERIXA"></span>
            <span class="brand-copy"><strong>نظام VERIXA</strong><small>جامعة العلوم الحديثة</small></span>
        </a>

        <div class="sidebar-label">مساحة الجامعة</div>
        <nav class="main-nav" aria-label="التنقل الرئيسي">
            <a class="nav-link is-active" href="{{ route('home') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1z"/><path d="M9 21v-7h6v7"/></svg>
                <span>نظرة عامة</span>
                <span class="nav-count">{{ str_pad((string) $totalCertificates, 2, '0', STR_PAD_LEFT) }}</span>
            </a>
            <a class="nav-link" href="#certificates">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg>
                <span>الشهادات</span>
            </a>
            @can('manage-students')
                <a class="nav-link" href="{{ route('students.create') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M16 11h6"/></svg>
                    <span>الطلاب</span>
                </a>
            @endcan
            @can('manage-certificate-requests')
                <a class="nav-link" href="{{ route('certificate-requests.index') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>
                    <span>طلبات التوثيق</span>
                    @if ($pendingCertificateRequests)
                        <span class="nav-count">{{ str_pad((string) $pendingCertificateRequests, 2, '0', STR_PAD_LEFT) }}</span>
                    @endif
                </a>
            @endcan
            @can('manage-payments')
                <a class="nav-link" href="{{ route('payments.settings') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M19.1 4.9 17 7M7 17l-2.1 2.1"/></svg>
                    <span>الرسوم والدفع</span>
                </a>
            @endcan
            @can('manage-staff-users')
                <a class="nav-link" href="{{ route('staff-users.index') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M19 8v6M16 11h6"/></svg>
                    <span>المستخدمون والصلاحيات</span>
                </a>
            @endcan
            <a class="nav-link" href="{{ route('verify.show') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4M8 11l2 2 4-4"/></svg>
                <span>التحقق العام</span>
                <span class="nav-external" aria-label="يفتح صفحة عامة">↗</span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="network-card">
                <span class="network-orbit" aria-hidden="true"><i></i><b></b><em></em></span>
                <div><small>منظومة التوثيق</small><strong><span class="live-dot"></span> سجل الجامعة</strong></div>
                <span class="network-pulse" aria-hidden="true"></span>
            </div>
            <form class="profile-button" method="POST" action="{{ route('logout') }}">
                @csrf
                <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                <span class="profile-copy"><strong>{{ auth()->user()->name }}</strong><small>جامعة العلوم الحديثة</small></span>
                <button class="profile-more" type="submit" aria-label="تسجيل الخروج">↗</button>
            </form>
        </div>
    </aside>

    <div class="mobile-scrim" x-show="menuOpen" x-transition.opacity @click="menuOpen = false" x-cloak></div>

    {{-- مساحة العمل: التاريخ والتنبيهات والترحيب وملخص السجل. --}}
    <main class="workspace" id="home">
        <header class="topbar">
            <button class="mobile-menu icon-button" type="button" aria-label="فتح القائمة" @click="menuOpen = !menuOpen">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <a class="brand topbar-brand" href="#home" aria-label="نظام VERIXA الرئيسي">
                <span class="brand-logo-frame"><img class="brand-logo-image" src="{{ asset('images/ums-verixa-logo.png') }}" alt="شعار VERIXA"></span>
                <span class="brand-copy"><strong>نظام VERIXA</strong></span>
            </a>
            <div class="breadcrumbs"><span>نظام VERIXA · جامعة العلوم الحديثة</span><i>/</i><strong>سجل VERIXA</strong></div>
            <div class="topbar-actions">
                <span class="date-stamp" x-text="today"></span>
                <button class="icon-button notification-button" type="button" aria-label="الإشعارات" @click="notify('لا توجد إشعارات جديدة.')">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><i></i>
                </button>
            </div>
        </header>

        <div class="page-content">
            <section class="welcome-row reveal-item">
                <div>
                    <div class="eyebrow"><span class="eyebrow-line"></span> نظام التوثيق الأكاديمي</div>
                    <h1>صباح الخير، <span>{{ auth()->user()->name }}</span><span class="title-spark" aria-hidden="true">✳</span></h1>
                    <p class="welcome-copy">كل شهادة في مكانها الصحيح. وسجلّها محفوظ كما أُصدر.</p>
                </div>
                @can('issue-certificates')
                    <a class="primary-action" href="{{ route('certificates.create') }}">
                        <span class="action-plus" aria-hidden="true">+</span> إصدار شهادة جديدة
                    </a>
                @endcan
            </section>

            <section class="overview-grid reveal-item" aria-label="ملخص الشهادات">
                <article class="metric metric-main">
                    <div class="metric-top"><span class="metric-label">إجمالي الشهادات</span><span class="metric-symbol">01 / سجل</span></div>
                    <div class="metric-value">{{ number_format($totalCertificates) }}</div>
                    <div class="metric-foot"><span>في سجل الجامعة</span></div>
                    <span class="metric-watermark" aria-hidden="true">V</span>
                </article>
                <article class="metric metric-issued">
                    <div class="metric-top"><span class="metric-label">موثّقة على الشبكة</span><span class="metric-icon icon-chain" aria-hidden="true">↗</span></div>
                    <div class="metric-value">{{ number_format($verifiedCertificates) }}</div>
                    <div class="metric-foot"><span class="mini-status status-ok"><i></i> موثّقة</span></div>
                    <div class="metric-rule"><span style="width: {{ $totalCertificates ? round($verifiedCertificates / $totalCertificates * 100) : 0 }}%"></span></div>
                </article>
                <article class="metric metric-pending">
                    <div class="metric-top"><span class="metric-label">بانتظار الإجراء</span><span class="metric-icon icon-pending" aria-hidden="true">◷</span></div>
                    <div class="metric-value">{{ number_format($pendingCertificates) }}</div>
                    <div class="metric-foot"><span class="pending-note"><i></i> بانتظار التوثيق</span></div>
                    <div class="pending-lines" aria-hidden="true"><i></i><i></i><i></i></div>
                </article>
            </section>

            {{-- تعريف موجز بالتحقق وبنية حفظ بصمة الشهادة. --}}
            <section class="feature-row reveal-item" id="verification">
                <article class="verify-feature">
                    <div class="feature-copy">
                        <div class="feature-kicker"><span class="feature-kicker-dot"></span> تحقق فوري <span class="feature-kicker-en">INSTANT VERIFY</span></div>
                        <h2>شهادة واحدة.<br><em>حقيقة لا تتغيّر.</em></h2>
                        <p>افحص حالة الشهادة وسلامة ملفها دون كشف بيانات الطالب.</p>
                        <a class="feature-link" href="{{ route('verify.show') }}">ابدأ التحقق <span aria-hidden="true">←</span></a>
                    </div>
                    <div class="certificate-art" aria-label="رسم تجريدي لشهادة موثقة">
                        <div class="art-halo"></div>
                        <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
                        <div class="art-document">
                            <div class="document-top"><span class="document-seal">ع</span><span class="document-university">جامعة العلوم الحديثة<small>MODERN SCIENCES UNIVERSITY</small></span></div>
                            <div class="document-rule"></div>
                            <span class="document-label">شهادة تخرج</span>
                            <span class="document-name"></span>
                            <span class="document-line document-line-wide"></span>
                            <span class="document-line document-line-short"></span>
                            <div class="document-bottom"><span class="document-sign"></span><span class="document-qr"><i></i><i></i><i></i><b></b></span></div>
                            <span class="verified-seal"><span>✓</span> موثّقة</span>
                        </div>
                        <span class="art-spark spark-a">✳</span><span class="art-spark spark-b">✦</span>
                        <span class="art-index">VERIXA / 01</span>
                    </div>
                </article>
                <aside class="chain-panel">
                    <div class="chain-heading"><span>بنية التوثيق</span><span class="chain-live"><i></i> محلي</span></div>
                    <div class="chain-visual" aria-label="حالة الاتصال بالشبكة">
                        <div class="chain-ring ring-outer"></div><div class="chain-ring ring-mid"></div><div class="chain-ring ring-inner"></div>
                        <div class="chain-core"><span class="core-check">✓</span></div>
                        <i class="chain-node node-one"></i><i class="chain-node node-two"></i><i class="chain-node node-three"></i>
                        <span class="chain-label label-one">بانتظار الشبكة</span><span class="chain-label label-two">SHA-256</span>
                    </div>
                    <div class="chain-detail"><span>بصمة الملف</span><strong>SHA-256</strong></div>
                    <div class="chain-detail"><span>حالة البلوك تشين</span><strong>غير متصل</strong></div>
                    <div class="chain-footer"><span class="secure-mark">⌑</span><span>سجل الشهادات الأكاديمية</span><span class="chain-footer-dot"></span></div>
                </aside>
            </section>

            {{-- جدول السجل؛ search وfilter يحددان filteredRecords المعروضة. --}}
            <section class="records-section reveal-item" id="certificates">
                <div class="section-heading">
                    <div><div class="section-overline">السجل الأكاديمي <span>· {{ now()->year }}</span></div><h2>أحدث الشهادات</h2></div>
                    <a href="#certificates" class="all-records">{{ $totalCertificates }} شهادة <span aria-hidden="true">←</span></a>
                </div>
                <div class="records-toolbar">
                    <label class="search-field">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                        <input type="search" placeholder="ابحث بالاسم أو الرقم الأكاديمي" x-model="search" aria-label="البحث في الشهادات">
                        <kbd>⌘ K</kbd>
                    </label>
                    <div class="records-select-filters">
                        <label class="records-select-filter">المؤهل
                            <select x-model="degreeFilter" aria-label="تصفية حسب المؤهل">
                                <option value="">كل المؤهلات</option>
                                @foreach ($degreeOptions as $degree)
                                    <option value="{{ $degree }}">{{ $degree }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="records-select-filter">التخصص
                            <select x-model="majorFilter" aria-label="تصفية حسب التخصص">
                                <option value="">كل التخصصات</option>
                                @foreach ($majorOptions as $major)
                                    <option value="{{ $major }}">{{ $major }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <div class="filter-group" role="group" aria-label="تصفية حسب الحالة">
                        <button type="button" :class="{ 'filter-active': filter === 'all' }" @click="filter = 'all'">الكل <span>{{ $records->count() }}</span></button>
                        <button type="button" :class="{ 'filter-active': filter === 'verified' }" @click="filter = 'verified'">موثّقة</button>
                        <button type="button" :class="{ 'filter-active': filter === 'pending' }" @click="filter = 'pending'">معلّقة</button>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="records-table">
                        <thead><tr><th scope="col">الطالب</th><th scope="col">المؤهل والتخصص</th><th scope="col">تاريخ الإصدار</th><th scope="col">الحالة</th><th scope="col">معرّف السجل</th><th scope="col"><span class="sr-only">إجراءات</span></th></tr></thead>
                        <tbody>
                            <template x-for="record in filteredRecords" :key="record.id">
                                <tr class="record-row">
                                    <td><div class="student-cell"><span class="student-avatar" :class="record.tone" x-text="record.initial"></span><span><strong x-text="record.name"></strong><small x-text="record.studentId"></small></span></div></td>
                                    <td><span class="degree-name" x-text="record.degree"></span><small class="degree-major" x-text="record.major"></small></td>
                                    <td><span class="date-cell" x-text="record.date"></span></td>
                                    <td><span class="status-pill" :class="record.status === 'verified' ? 'pill-verified' : 'pill-pending'"><i></i><span x-text="record.status === 'verified' ? 'موثّقة' : 'قيد التأكيد'"></span></span></td>
                                    <td><code class="record-hash" x-text="record.hash"></code></td>
                                    <td><a class="row-action" :href="record.url" aria-label="عرض الشهادة">↗</a></td>
                                </tr>
                            </template>
                            <tr x-show="filteredRecords.length === 0"><td colspan="6" class="empty-state">لا توجد نتائج مطابقة. جرّب عبارة بحث أخرى.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="table-foot"><span>يعرض <strong x-text="filteredRecords.length.toString().padStart(2, '0')"></strong> من {{ $records->count() }} شهادة حديثة</span><span class="table-foot-note">سجل الجامعة</span></div>
            </section>

            <footer class="page-footer"><span>VERIXA <i>×</i> جامعة العلوم الحديثة</span><span>توثيق أكاديمي، بثقة رقمية.</span><span class="footer-version">سجل أكاديمي موثوق</span></footer>
        </div>
    </main>

    <div class="toast-message" role="status" aria-live="polite" x-show="toast" x-transition x-text="toast" x-cloak></div>
</body>
</html>