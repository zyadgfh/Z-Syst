/* Z-Syst landing page interactions.
 * The Arabic page is rendered by Blade; this file only swaps the copy to English
 * (and back) and drives the mobile menu. No markup is built here, so the page
 * stays readable without JavaScript and nothing depends on innerHTML.
 */
(function () {
    'use strict';

    var en = {
        nav1: 'Platform',
        nav2: 'Capabilities',
        nav3: 'How it works',
        nav4: 'FAQ',
        switch: 'عربي',
        login: 'Sign in',
        eyebrow: 'A calmer operating system for pharmacy teams',
        title: 'Everything your team needs, in one rhythm.',
        intro: 'Z-Syst brings inventory, sales, branches, and reporting into one clear space so you can act before a warning becomes a problem.',
        primary: 'Explore the platform',
        secondary: 'See how it works',
        trust: 'Built for pharmacy teams that keep moving',
        live: 'Today’s operations',
        liveSub: 'Live update · 09:41 AM',
        stock: 'Inventory health',
        sales: 'Today’s sales',
        salesUnit: 'SAR',
        chartLabel: 'Weekly performance',
        chartAlt: 'Weekly performance chart',
        alerts: 'Needs your attention',
        alertOne: '3 items are near reorder level',
        alertTwo: 'Supplier order review is ready',
        operational: 'Operational clarity from day one',
        operationalText: 'You do not need a crowded dashboard to know what is happening. Z-Syst puts priorities in order so your team can focus on what matters.',
        cap1Title: 'Inventory that knows the next move',
        cap1Text: 'Track expiry, movement, and reorder levels without scattered spreadsheets.',
        cap2Title: 'A smoother sales floor',
        cap2Text: 'Fast point of sale, clear receipts, and a complete record of every transaction.',
        cap3Title: 'Reports that lead to action',
        cap3Text: 'Turn daily numbers into a practical view of margin, supply, and performance.',
        storyEyebrow: 'From details to the bigger picture',
        storyTitle: 'One space that shows what your team needs now.',
        storyText: 'From the first sign-in to closing time, the context stays with you: what happened, why it happened, and the best next move.',
        step1Title: 'Connect',
        step1Text: 'Bring branches, inventory, and sales into one source of truth.',
        step2Title: 'Understand',
        step2Text: 'Read clear signals instead of searching across screens.',
        step3Title: 'Move',
        step3Text: 'Make the next decision with more speed and confidence.',
        ctaTitle: 'Ready to bring order to the day?',
        ctaText: 'Take a short tour of Z-Syst and see how your team can operate with a calmer rhythm.',
        ctaButton: 'Take the tour',
        faqTitle: 'Questions before you start',
        faq1Q: 'Does Z-Syst work for multiple branches?',
        faq1A: 'Yes. Z-Syst is designed for multi-branch teams with one view of inventory, sales, and reporting.',
        faq2Q: 'Can we start without changing everything?',
        faq2A: 'Absolutely. Start with the workflow you need now, then expand as your team grows.',
        faq3Q: 'How does it handle permissions?',
        faq3A: 'Give each role the right level of access, with a clear record of important actions.',
        footer: 'Calmer operations. Clearer decisions. Stronger pharmacies.'
    };

    var titles = {
        ar: 'Z-Syst — إيقاع واحد لإدارة صيدليتك',
        en: 'Z-Syst — One rhythm for your pharmacy'
    };

    // Snapshot the server-rendered Arabic copy so the switch is lossless.
    var ar = {};
    document.querySelectorAll('[data-i18n]').forEach(function (el) {
        ar[el.getAttribute('data-i18n')] = el.textContent;
    });

    var arAttr = [];
    document.querySelectorAll('[data-i18n-attr]').forEach(function (el) {
        el.getAttribute('data-i18n-attr').split(',').forEach(function (pair) {
            var parts = pair.split(':');
            if (parts.length !== 2) { return; }
            arAttr.push({ el: el, attr: parts[0].trim(), key: parts[1].trim(), value: el.getAttribute(parts[0].trim()) });
        });
    });

    var lang = 'ar';

    function apply(next) {
        var dict = next === 'en' ? en : ar;
        lang = next;
        document.documentElement.lang = next;
        document.documentElement.dir = next === 'en' ? 'ltr' : 'rtl';
        document.documentElement.classList.toggle('lang-en', next === 'en');
        document.documentElement.classList.toggle('lang-ar', next !== 'en');
        document.title = titles[next];

        document.querySelectorAll('[data-i18n]').forEach(function (el) {
            var key = el.getAttribute('data-i18n');
            if (Object.prototype.hasOwnProperty.call(dict, key)) {
                el.textContent = dict[key];
            }
        });

        arAttr.forEach(function (item) {
            var source = next === 'en' ? en : ar;
            var value = source[item.key] || item.value;
            item.el.setAttribute(item.attr, value);
        });
    }

    var switchButton = document.querySelector('[data-lang]');
    if (switchButton) {
        switchButton.addEventListener('click', function () {
            apply(lang === 'ar' ? 'en' : 'ar');
        });
    }

    var menu = document.querySelector('[data-menu]');
    var mobile = document.querySelector('#mobile-menu');
    if (menu && mobile) {
        menu.addEventListener('click', function () {
            var open = menu.getAttribute('aria-expanded') === 'true';
            menu.setAttribute('aria-expanded', String(!open));
            mobile.hidden = open;
        });
        mobile.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                menu.setAttribute('aria-expanded', 'false');
                mobile.hidden = true;
            });
        });
    }
})();
