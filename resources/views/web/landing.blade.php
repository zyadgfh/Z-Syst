<!doctype html>
<html lang="ar" dir="rtl" class="lang-ar">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8f7">
    <meta name="description" content="Z-Syst — منصة تشغيل الصيدليات متعددة الفروع.">
    <title>Z-Syst — إيقاع واحد لإدارة صيدليتك</title>
    <link rel="stylesheet" href="{{ asset('landing/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('landing/style.css') }}">
</head>
<body>
<header class="site-header">
    <a class="brand" href="#top" aria-label="Z-Syst home"><span class="brand-symbol">Z</span><span>Z-Syst</span></a>
    <nav class="desktop-nav" aria-label="Primary navigation">
        <a href="#platform" data-i18n="nav1">المنصة</a>
        <a href="#capabilities" data-i18n="nav2">المزايا</a>
        <a href="#how" data-i18n="nav3">كيف تعمل</a>
        <a href="#faq" data-i18n="nav4">الأسئلة الشائعة</a>
    </nav>
    <div class="header-actions">
        <button class="language-switch" type="button" data-lang aria-label="Change language" data-i18n="switch">EN</button>
        <a class="login-link" href="#contact" data-i18n="login">تسجيل الدخول</a>
        <button class="menu-button" type="button" data-menu aria-expanded="false" aria-controls="mobile-menu"><span></span><span></span></button>
    </div>
</header>

<div id="mobile-menu" class="mobile-menu" hidden>
    <nav aria-label="Mobile navigation">
        <a href="#platform" data-i18n="nav1">المنصة</a>
        <a href="#capabilities" data-i18n="nav2">المزايا</a>
        <a href="#how" data-i18n="nav3">كيف تعمل</a>
        <a href="#faq" data-i18n="nav4">الأسئلة الشائعة</a>
    </nav>
</div>

<main id="top">
    <section class="hero section-shell" id="platform">
        <div class="hero-copy">
            <p class="eyebrow"><span class="eyebrow-dot"></span><span data-i18n="eyebrow">نظام تشغيل الصيدلية، بهدوء أكثر</span></p>
            <h1 data-i18n="title">كل ما يحتاجه فريقك، في إيقاع واحد.</h1>
            <p class="hero-intro" data-i18n="intro">Z-Syst يجمع المخزون والمبيعات والفروع والتقارير في مساحة واضحة تساعدك على اتخاذ القرار قبل أن يتحول التنبيه إلى مشكلة.</p>
            <div class="hero-actions">
                <a class="button button-primary" href="#contact"><span data-i18n="primary">اكتشف المنصة</span><span aria-hidden="true">↗</span></a>
                <a class="text-link" href="#how"><span data-i18n="secondary">شاهد كيف تعمل</span><span aria-hidden="true">↓</span></a>
            </div>
            <p class="trust-line"><span class="trust-mark">✦</span><span data-i18n="trust">مصمم لفرق الصيدليات التي لا تتوقف</span></p>
        </div>

        <div class="dashboard-card" aria-label="عمليات اليوم" data-i18n-attr="aria-label:live">
            <div class="card-top">
                <div><span class="live-dot"></span><strong data-i18n="live">عمليات اليوم</strong><p data-i18n="liveSub">تحديث مباشر · 09:41 ص</p></div>
                <span class="more-dot">···</span>
            </div>
            <div class="metric-grid">
                <div class="metric">
                    <span data-i18n="stock">صحة المخزون</span>
                    <strong>94.8%</strong>
                    <small class="positive">+8.4%</small>
                    <div class="progress"><i></i></div>
                </div>
                <div class="metric">
                    <span data-i18n="sales">مبيعات اليوم</span>
                    <strong>18,420 <small data-i18n="salesUnit">ر.س</small></strong>
                    <div class="mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
                </div>
            </div>
            <div class="chart-wrap">
                <div class="chart-label"><span data-i18n="chartLabel">أداء الأسبوع</span><span>+12.6%</span></div>
                <svg viewBox="0 0 440 120" role="img" aria-label="رسم بياني لأداء الأسبوع" data-i18n-attr="aria-label:chartAlt">
                    <path d="M0 98 C35 88 38 75 70 82 S112 92 140 57 S180 63 208 54 S252 74 276 42 S316 58 342 27 S385 48 440 12" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                    <path d="M0 98 C35 88 38 75 70 82 S112 92 140 57 S180 63 208 54 S252 74 276 42 S316 58 342 27 S385 48 440 12 L440 120 L0 120Z" fill="url(#fill)" opacity=".18"/>
                    <defs><linearGradient id="fill" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#35c49a"/><stop offset="1" stop-color="#35c49a" stop-opacity="0"/></linearGradient></defs>
                </svg>
            </div>
            <div class="alerts">
                <span class="alert-title" data-i18n="alerts">تنبيهات تحتاج انتباهك</span>
                <p><b>↗</b><span data-i18n="alertOne">3 أصناف تقترب من حد إعادة الطلب</span></p>
                <p><b>✓</b><span data-i18n="alertTwo">مراجعة طلبية المورد جاهزة</span></p>
            </div>
        </div>
    </section>

    <section class="intro-section section-shell" id="capabilities">
        <div class="section-heading">
            <p class="eyebrow" data-i18n="operational">وضوح تشغيلي من أول يوم</p>
            <h2 data-i18n="operationalText">لا تحتاج إلى لوحة مزدحمة لتعرف ما يحدث. Z-Syst يرتب الأولويات ويترك فريقك يركز على ما يهم.</h2>
        </div>
        <div class="capability-list">
            <article class="capability">
                <span class="cap-number">01</span>
                <div><h3 data-i18n="cap1Title">مخزون يعرف الخطوة التالية</h3><p data-i18n="cap1Text">تتبع الصلاحية والحركة والحد الأدنى لإعادة الطلب دون جداول متفرقة.</p></div>
                <span class="arrow" aria-hidden="true">↗</span>
            </article>
            <article class="capability">
                <span class="cap-number">02</span>
                <div><h3 data-i18n="cap2Title">مبيعات أسهل للفريق</h3><p data-i18n="cap2Text">نقطة بيع سريعة، فواتير واضحة، وسجل كامل لكل عملية من أول نقرة.</p></div>
                <span class="arrow" aria-hidden="true">↗</span>
            </article>
            <article class="capability">
                <span class="cap-number">03</span>
                <div><h3 data-i18n="cap3Title">تقارير تقود القرار</h3><p data-i18n="cap3Text">حوّل الأرقام اليومية إلى صورة عملية عن الربحية والتوريد والأداء.</p></div>
                <span class="arrow" aria-hidden="true">↗</span>
            </article>
        </div>
    </section>

    <section class="story-section section-shell" id="how">
        <div class="story-panel">
            <div class="story-copy">
                <p class="eyebrow" data-i18n="storyEyebrow">من التفاصيل إلى الصورة الكبيرة</p>
                <h2 data-i18n="storyTitle">مساحة واحدة تكشف ما يحتاجه فريقك الآن.</h2>
                <p data-i18n="storyText">من أول تسجيل دخول حتى إغلاق اليوم، يبقى السياق حاضرًا: ماذا حدث، لماذا حدث، وما الخطوة الأفضل التالية.</p>
                <a class="button button-dark" href="#contact"><span data-i18n="ctaButton">ابدأ الجولة</span><span aria-hidden="true">↗</span></a>
            </div>
            <div class="steps">
                <div class="step"><span>01</span><div><strong data-i18n="step1Title">اجمع</strong><p data-i18n="step1Text">اربط الفروع والمخزون والمبيعات في مصدر واحد.</p></div></div>
                <div class="step"><span>02</span><div><strong data-i18n="step2Title">افهم</strong><p data-i18n="step2Text">اقرأ مؤشرات واضحة بدل البحث بين الشاشات.</p></div></div>
                <div class="step"><span>03</span><div><strong data-i18n="step3Title">تحرك</strong><p data-i18n="step3Text">اتخذ قرارًا أسرع بثقة أكبر.</p></div></div>
            </div>
        </div>
    </section>

    <section class="cta-section section-shell" id="contact">
        <div>
            <p class="eyebrow">Z-Syst / 2026</p>
            <h2 data-i18n="ctaTitle">جاهز لترتيب يومك التشغيلي؟</h2>
            <p data-i18n="ctaText">ابدأ بجولة قصيرة داخل Z-Syst، واكتشف كيف يمكن لفريقك أن يعمل بإيقاع أهدأ.</p>
        </div>
        <a class="button button-primary" href="mailto:hello@z-syst.com"><span data-i18n="ctaButton">ابدأ الجولة</span><span aria-hidden="true">↗</span></a>
    </section>

    <section class="faq-section section-shell" id="faq">
        <div class="faq-heading">
            <p class="eyebrow">FAQ</p>
            <h2 data-i18n="faqTitle">أسئلة قبل البداية</h2>
        </div>
        <div class="faq-list">
            <details open><summary><span data-i18n="faq1Q">هل يناسب Z-Syst أكثر من فرع؟</span><span aria-hidden="true">+</span></summary><p data-i18n="faq1A">نعم. صُمم Z-Syst للفرق متعددة الفروع مع رؤية موحدة للمخزون والمبيعات والتقارير.</p></details>
            <details><summary><span data-i18n="faq2Q">هل أستطيع البدء دون تغيير كل شيء؟</span><span aria-hidden="true">+</span></summary><p data-i18n="faq2A">بالتأكيد. ابدأ من الوحدة التي تحتاجها الآن، ثم وسّع الاستخدام تدريجيًا مع نمو فريقك.</p></details>
            <details><summary><span data-i18n="faq3Q">كيف يتعامل النظام مع الصلاحيات؟</span><span aria-hidden="true">+</span></summary><p data-i18n="faq3A">تستطيع منح كل دور مستوى الوصول المناسب، مع سجل واضح للعمليات المهمة.</p></details>
        </div>
    </section>
</main>

<footer class="site-footer section-shell">
    <div class="brand footer-brand"><span class="brand-symbol">Z</span><span>Z-Syst</span></div>
    <p data-i18n="footer">إدارة أهدأ. قرارات أوضح. صيدلية أقوى.</p>
    <span>© 2026 Z-Syst</span>
</footer>

<script src="{{ asset('landing/landing.js') }}" defer></script>
</body>
</html>
