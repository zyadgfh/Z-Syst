<?php

/*
|--------------------------------------------------------------------------
| Admin themes
|--------------------------------------------------------------------------
|
| One layout skeleton, several skins. A theme is a key that lands on
| <html data-theme="..."> and picks the matching block in
| public/assets/css/themes.css; everything else (markup, routing, data)
| is identical for every theme.
|
| Adding a theme:
|   1. add an entry here (label + the three swatch colours the picker shows),
|   2. add a `[data-theme="<key>"]` block and its dark variant to themes.css.
| Nothing else needs to change: the picker, the validation and the
| per-user persistence all read this file.
|
| `default` is the theme new users see until they choose one. A saved per-user
| preference always takes precedence.
|
*/

return [

    'default' => 'editorial',

    'themes' => [

        'baseline' => [
            'label_ar' => 'الوضع الحالي',
            'label_en' => 'Current',
            'note_ar' => 'اللي التطبيق عليه دلوقتي: أزرق، أبيض، حواف مدورة.',
            'note_en' => 'What the app uses today: blue, white, rounded edges.',
            'swatch' => ['#0066cc', '#ffffff', '#f5f5f7'],
        ],

        'editorial' => [
            'label_ar' => 'تحريري عربي',
            'label_en' => 'Arabic editorial',
            'note_ar' => 'ورق دافي، خط كوفي للعناوين، أخضر صيدلية واحد، خطوط رفيعة بدل الظل.',
            'note_en' => 'Warm paper, Kufi headings, one deep pharmacy green, hairlines instead of shadows.',
            'swatch' => ['#0f5132', '#f6f1e7', '#14372a'],
        ],

        'charcoal' => [
            'label_ar' => 'فحمي ونحاسي',
            'label_en' => 'Charcoal & copper',
            'note_ar' => 'فحم غامق مع لمسة نحاسية دافية.',
            'note_en' => 'Deep charcoal with one warm copper accent.',
            'swatch' => ['#c98b3f', '#171512', '#f0e7db'],
        ],

        'soft' => [
            'label_ar' => 'ناعم',
            'label_en' => 'Soft',
            'note_ar' => 'زي تطبيق موبايل: أسطح مدورة، أيقونات ملونة، أزرار وأوسمة على شكل حبة.',
            'note_en' => 'Native app feel: rounded surfaces, tinted icon tiles, pill badges and pill buttons.',
            'swatch' => ['#3b6ef6', '#ffffff', '#eef2fb'],
        ],

    ],

];
