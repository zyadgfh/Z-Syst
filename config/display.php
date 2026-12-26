<?php

/*
|--------------------------------------------------------------------------
| Display preferences: month names and currency
|--------------------------------------------------------------------------
|
| Two per-user presentation choices, both stored on app_users so they follow
| the user to every screen and every device (same mechanism as the theme in
| config/themes.php):
|
|   month_language    NULL = follow the interface language (today's behaviour),
|                     'ar' or 'en' = always that language.
|   currency_code     NULL = the app's default currency (Currency::is_default),
|   currency_symbol   'ar'/'en' independent: an explicit code, symbol, side and
|   currency_position unit, for the people who want EGP / ج.م on screen and the
|   currency_unit     code EGP in an exported sheet.
|
| NULL in every currency column means "exactly what the app does today": the
| default currency row decides the code, the symbol and the side, and the
| symbol is used rather than the code. Nothing changes for an existing user
| until they pick something.
|
| This file is the only place a month name or a currency preset is declared:
| display_month_name()/display_currency() (app/Helpers/Helper.php) read it,
| and the picker renders from it, so adding a currency needs no other edit.
|
*/

return [

    'month' => [

        // How a user who never chose a language reads months.
        'default' => 'auto',

        'languages' => [
            'ar' => ['label_ar' => 'العربية', 'label_en' => 'Arabic'],
            'en' => ['label_ar' => 'English', 'label_en' => 'English'],
        ],

        'names' => [
            'ar' => [
                'long' => [
                    1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
                    7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
                ],
                'short' => [
                    1 => 'ينا', 2 => 'فبر', 3 => 'مار', 4 => 'أبر', 5 => 'ماي', 6 => 'يون',
                    7 => 'يول', 8 => 'أغس', 9 => 'سبت', 10 => 'أكت', 11 => 'نوف', 12 => 'ديس',
                ],
            ],
            'en' => [
                'long' => [
                    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
                    7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
                ],
                'short' => [
                    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun',
                    7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
                ],
            ],
        ],

    ],

    'currency' => [

        // How an amount is written when the user has not chosen.
        'default_unit' => 'symbol',
        'default_position' => 'left',

        'units' => ['symbol', 'code'],
        'positions' => ['left', 'right'],

        // The picker lists these. `symbol`/`position` are the values stored on
        // the user when they pick the preset, so the display never depends on
        // what the currencies table happens to hold for that code.
        'presets' => [
            'EGP' => [
                'symbol' => 'ج.م',
                'position' => 'right',
                'label_ar' => 'جنيه مصري',
                'label_en' => 'Egyptian pound',
            ],
            'USD' => [
                'symbol' => '$',
                'position' => 'left',
                'label_ar' => 'دولار أمريكي',
                'label_en' => 'US dollar',
            ],
            'EUR' => [
                'symbol' => '€',
                'position' => 'left',
                'label_ar' => 'يورو',
                'label_en' => 'Euro',
            ],
            'GBP' => [
                'symbol' => '£',
                'position' => 'left',
                'label_ar' => 'جنيه إسترليني',
                'label_en' => 'Pound sterling',
            ],
            'SAR' => [
                'symbol' => 'ر.س',
                'position' => 'right',
                'label_ar' => 'ريال سعودي',
                'label_en' => 'Saudi riyal',
            ],
            'AED' => [
                'symbol' => 'د.إ',
                'position' => 'right',
                'label_ar' => 'درهم إماراتي',
                'label_en' => 'UAE dirham',
            ],
            'KWD' => [
                'symbol' => 'د.ك',
                'position' => 'right',
                'label_ar' => 'دينار كويتي',
                'label_en' => 'Kuwaiti dinar',
            ],
            'QAR' => [
                'symbol' => 'ر.ق',
                'position' => 'right',
                'label_ar' => 'ريال قطري',
                'label_en' => 'Qatari riyal',
            ],
        ],

    ],

];
