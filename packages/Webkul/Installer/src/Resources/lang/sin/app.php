<?php

return [
    'seeders' => [
        'attribute' => [
            'attribute-families' => [
                'default' => 'පෙරනිමවේ',
            ],

            'attribute-groups' => [
                'description' => 'විස්තර',
                'general' => 'සාමානේඉ',
                'inventories' => 'වෘක්ත',
                'meta-description' => 'මැටා වෘක්ත',
                'price' => 'මිල',
                'rma' => 'RMA',
                'settings' => 'සැකසොක්ක',
                'shipping' => 'නාශීලන',
            ],

            'attributes' => [
                'allow-rma' => 'RMA ඉඩ දෙන්න',
                'brand' => 'සීනික',
                'color' => 'වර්ණ',
                'cost' => 'පිරතූ',
                'description' => 'විස්තර',
                'featured' => 'විභඟය',
                'guest-checkout' => 'මෘදු වට්ටක්',
                'height' => 'උඹට',
                'length' => 'දුරක්කට',
                'manage-stock' => 'වෘක්ත කළමනාක්ක',
                'meta-description' => 'මැටා වෘක්ත',
                'meta-keywords' => 'මැටා මාළු වල',
                'meta-title' => 'මැටා මාළු',
                'name' => 'නම',
                'new' => 'නව',
                'price' => 'මිල',
                'product-number' => 'නිෂ්කල අංකය',
                'rma-rules' => 'RMA නියමයන්',
                'short-description' => 'කොදු විස්තර',
                'size' => 'ප්රමාණක්',
                'sku' => 'SKU කේඑ',
                'special-price' => 'විාළු මිල',
                'special-price-from' => 'විාළු මිල සිට',
                'special-price-to' => 'විාළු මිල දක්වා',
                'status' => 'තත්ත්වක්',
                'tax-category' => 'බද කටක්',
                'url-key' => 'URL යතුර',
                'visible-individually' => 'ප්රභේදනවක්',
                'weight' => 'බර',
                'width' => 'පළල',
            ],

            'attribute-options' => [
                'black' => 'කළු',
                'green' => 'කොළ',
                'l' => 'L',
                'm' => 'M',
                'red' => 'රතු',
                's' => 'S',
                'white' => 'සුව',
                'xl' => 'XL',
                'yellow' => 'කහු',
            ],
        ],

        'category' => [
            'categories' => [
                'description' => 'මූලාශ්ර විස්තර',
                'name' => 'මූලා',
            ],
        ],

        'cms' => [
            'pages' => [
                'about-us' => [
                    'content' => 'අපි අපිටාළ විස්තර',
                    'title' => 'අපි',
                ],

                'contact-us' => [
                    'content' => 'අපි සීමා විස්තර',
                    'title' => 'අපි',
                ],

                'customer-service' => [
                    'content' => 'පොක්කභොක්කභොක්ක විස්තර',
                    'title' => 'පොක්කභොක්කභොක්ක',
                ],

                'payment-policy' => [
                    'content' => 'ණපොක් පොක්ක විස්තර',
                    'title' => 'ණපොක් පොක්ක',
                ],

                'privacy-policy' => [
                    'content' => 'පුරුෂනා පොක්කොදත්',
                    'title' => 'පුරුෂනා',
                ],

                'refund-policy' => [
                    'content' => 'ණපොක් පොක්ක විස්තර',
                    'title' => 'ණපොක් පොක්ක',
                ],

                'return-policy' => [
                    'content' => 'පිාක්ක පොක්ක විස්තර',
                    'title' => 'පිාක්ක පොක්ක',
                ],

                'shipping-policy' => [
                    'content' => 'නාශීලන පොක්ක විස්තර',
                    'title' => 'නාශීලන පොක්ක',
                ],

                'terms-conditions' => [
                    'content' => 'භොක්ක සහේ කොකේකොදත්',
                    'title' => 'භොක්ක සහේ කොකේකොදත්',
                ],

                'terms-of-use' => [
                    'content' => 'භොක්ක සහේ භොක්කේකොදත්',
                    'title' => 'භොක්ක සහේ භොක්කේකොදත්',
                ],

                'whats-new' => [
                    'content' => 'නොක්කොදත් පොක්කොදත්',
                    'title' => 'නොක්ක',
                ],
            ],
        ],

        'core' => [
            'channels' => [
                'meta-description' => 'පෙරනිමවේ සෙදවොව මෙටා වෘක්ත',
                'meta-keywords' => 'පෙරනිමවේ සෙදවොව මෙටා මාලු',
                'meta-title' => 'පෙරනිමවේ සෙදවොව',
                'name' => 'පෙරනිමවේ',
            ],

            'currencies' => [
                'AED' => 'එක්සත් අරාබි ඩිර්හෑම්',
                'ARS' => 'ආර්ජන්ටින් පොසෝ',
                'AUD' => 'ඕස්ට්‍රේලියානු ඩොලර්',
                'BDT' => 'බංග්ලාදේශිය ටාකා',
                'BHD' => 'බහරේන් ඩිනාර්',
                'BIF' => 'බුරුන්දි ෆ්‍රෑන්ක්',
                'BRL' => 'බ්‍රසීල රියල්',
                'CAD' => 'කැනේඩියානු ඩොලර්',
                'CDF' => 'කොංගෝ ෆ්‍රෑන්ක්',
                'CHF' => 'ස්විස් ෆ්රෑන්ක්',
                'CLP' => 'චිලියන් පැසෝ',
                'CNY' => 'චීන යුයාන්',
                'COP' => 'කොලොම්බියානු පැසෝ',
                'CZK' => 'චෙක් කොරුනා',
                'DKK' => 'ඩැනිෂ් ක්‍රෝන්',
                'DZD' => 'ඇල්ජීරියානු ඩිනාර්',
                'EGP' => 'ඊජිප්තු පවුම්',
                'EUR' => 'යුරෝ',
                'FJD' => 'ෆිජියන් ඩොලර්',
                'GBP' => 'බ්‍රිතාන්‍ය පවුම්',
                'HKD' => 'හොංකොං ඩොලර්',
                'HUF' => 'හන්ගේරියානු ෆොරින්ට්',
                'IDR' => 'ඉන්දුනීසියානු රුපියලිය',
                'ILS' => 'ඊශ්‍රායෙල් නව ශෙකල්',
                'INR' => 'ඉන්දියානු රුපියලිය',
                'JOD' => 'ජෝර්දාන් ඩිනාර්',
                'JPY' => 'ජපන් යෙන්',
                'KES' => 'කෙන්යානු ශිලිං',
                'KRW' => 'දකුණු කොරියානු වොන්',
                'KWD' => 'කුවේටි ඩිනාර්',
                'KZT' => 'කසකස්තානි ටෙන්ගෙ',
                'LBP' => 'ලෙබනීස් පවුම්',
                'LKR' => 'ශ්‍රී ලංකා රුපියලිය',
                'LYD' => 'ලිබියානු ඩිනාර්',
                'MAD' => 'මොරොක්කානු ඩිර්හෑම්',
                'MUR' => 'මුරුසියානු රුපියලිය',
                'MXN' => 'මෙක්සිකානු පෙසෝ',
                'MYR' => 'මැලේසියානු රින්ගිට්',
                'NGN' => 'නයිජීරියානු නයිරා',
                'NOK' => 'නෝර්වීජියානු ක්‍රෝන්',
                'NPR' => 'නේපාලිස් රුපියලිය',
                'NZD' => 'නවසීලන්ත ඩොලර්',
                'OMR' => 'ඕමාන් රියාල්',
                'PAB' => 'පැනමාන් බැල්බෝවා',
                'PEN' => 'පේරුවීනු නියුවෝ සොල්',
                'PHP' => 'පිලිපීන පොසෝ',
                'PKR' => 'පාකිස්තානි රුපියලිය',
                'PLN' => 'පොලිෂ් ස්ලොටි',
                'PYG' => 'පැරගුවේ ගුවරානි',
                'QAR' => 'කටාර් රියාල්',
                'RON' => 'රොමේනියානු ලෙව්',
                'RUB' => 'රුසියන් රූබල්',
                'RWF' => 'රුවන්ඩා ෆ්‍රෑන්ක්',
                'SAR' => 'සවුදි රියාල්',
                'SEK' => 'ස්වීඩන් ක්‍රෝන්',
                'SGD' => 'සිංගප්පූරු ඩොලර්',
                'SOS' => 'සෝමාලියානු ශිලිං',
                'SSP' => 'දකුණු සුඩාන පවුම්',
                'THB' => 'තායි බාත්',
                'TND' => 'ටියුනීසියානු ඩිනාර්',
                'TRY' => 'තුර්කි ලිරා',
                'TWD' => 'නව තායිවාන් ඩොලර්',
                'TZS' => 'ටැන්සානියානු ශිලිං',
                'UAH' => 'යුක්රේනියානු හ්‍රිව්නියා',
                'UGX' => 'උගන්ඩා ශිලිං',
                'USD' => 'එක්සත් ජනපදය',
                'UZS' => 'උස්බෙකිස්ථාන සොම්',
                'VES' => 'වෙනිසියුලාන් බොලිවාර්',
                'VND' => 'වියට්නාමීසියානු ඩොන්',
                'XAF' => 'CFA ෆ්රෑන්ක් BEAC',
                'XOF' => 'CFA ෆ්රෑන්ක් BCEAO',
                'ZAR' => 'දකුණු අප්රිකානු රෑන්ඩ්',
                'ZMW' => 'සැම්බියානු ක්වාචා',
            ],

            'locales' => [
                'ar' => 'අරාබි',
                'bn' => 'බෙංගාලි',
                'ca' => 'කැටලන්',
                'de' => 'ජර්මන්',
                'en' => 'ඉංග්රීස්',
                'es' => 'ස්පෙය්බ්',
                'fa' => 'පජිස්',
                'fr' => 'ප්‍රංශ්',
                'he' => 'හීබෲ',
                'hi_IN' => 'හින්දි',
                'id' => 'ඉන්දුනීසියන්',
                'it' => 'ඉතලි',
                'ja' => 'ජපනීස්',
                'nl' => 'ලංදු',
                'pl' => 'පොලිෂ්',
                'pt_BR' => 'බ්‍රසිලියන් පෙරෙසියන්',
                'ro' => 'රොමේනියානු',
                'ru' => 'රුසියන්',
                'sin' => 'සිංහල',
                'sw' => 'ස්වාහිලි',
                'tr' => 'තුර්කි',
                'uk' => 'යුක්රේනියා',
                'zh_CN' => 'චීන අච්චේම',
                'zh_TW' => 'චීන (සාම්ප්‍රදායික)',
            ],
        ],

        'customer' => [
            'customer-groups' => [
                'general' => 'පෙරනිමවේ',
                'guest' => 'මාදී',
                'wholesale' => 'බිලිකාරෙකා',
            ],
        ],

        'inventory' => [
            'inventory-sources' => [
                'name' => 'පෙරනිමවේ',
            ],
        ],

        'shop' => [
            'theme-customizations' => [
                'bold-collections' => [
                    'content' => [
                        'btn-title' => 'ආභර බලන්න',
                        'description' => 'අපේ නව තරුණු භාණයම එකට පහළ රචන්ඩ හා ආදාන ශතුර්අංග සහත්දන ආදානයන් සඳහා පරාස්වයක් අනුබැඳතුවනු. රුපුරේව වර්ණ රහුලක් සහ සුවද නැවත ඔබේ ඉඟිපයම නැවත රහුලා කිරීමට හොඳින් ආදානයක්.',
                        'title' => 'අපේ නව බෝල්ඩිටම සංයලුමට අයිකරනු ලැබේ!',
                    ],

                    'name' => 'විකාශකභාපකභාපක.',
                ],

                'bold-collections-2' => [
                    'content' => [
                        'btn-title' => 'එකතු බලන්න',
                        'description' => 'අපගෙ Bold එකතුව නිර්භීත සැලසුම් සහ කැපී පෙනෙන, ජීවමාන වර්ණ සමඟ ඔබේ ඇඳුම් ගබඩාව නැවත අර්ථ දැක්වීමට මෙහි ඇත. නිර්භීත රටා වලින් බලවත් වර්ණ තෙක්, සාමාන්‍ය දෙවලින් බැහැරව අසාමාන්‍ය දෙයට පිවිසීමට මෙය ඔබේ අවස්ථාවයි.',
                        'title' => 'අපගෙ නව එකතුව සමඟ ඔබේ නිර්භීතභාවය මුදා හරින්න!',
                    ],

                    'name' => 'Bold එකතුව',
                ],

                'book-tickets' => [
                    'name' => 'ටිකට් වෙන්කරවා ගන්න',

                    'options' => [
                        'title' => 'ටිකට් වෙන්කරවා ගන්න',
                    ],
                ],

                'categories-collections' => [
                    'name' => 'ප්රෘදාආභර',
                ],

                'footer-links' => [
                    'name' => 'පිටු සබැඳු',

                    'options' => [
                        'about-us' => 'අප පිළිබදව',
                        'contact-us' => 'සමස්ත කරනවා',
                        'customer-service' => 'ප්‍රකාශ සේවා',
                        'payment-policy' => 'ගොණ පෞද්ගලිකත්ව',
                        'privacy-policy' => 'පෞද්ගලිකත්ව පෞද්ගලිකත්ව',
                        'refund-policy' => 'හරිනායකින් පෞද්ගලිකත්ව.',
                        'return-policy' => 'ආපසුම පෞද්ගලිකත්ව.',
                        'shipping-policy' => 'පෞද්ගලිකත්වකයක්ෂපෙරක්ෂ',
                        'terms-conditions' => 'භාවිත සෞවිත',
                        'terms-of-use' => 'භාවිත භාවිත භාවිත',
                        'whats-new' => 'අලුත් කුමුගුණපෙරක්ෂ',
                    ],
                ],

                'game-container' => [
                    'content' => [
                        'sub-title-1' => 'අපේ සංයලුම',
                        'sub-title-2' => 'අපේ සංයලුම',
                        'title' => 'අපේ නව එකට මෙහෙම හේතුව!',
                    ],

                    'name' => 'ගේම් කොන්ටේනර්',
                ],

                'image-carousel' => [
                    'name' => 'රූපය උත්තම් සෙදවොව',

                    'sliders' => [
                        'title' => 'නව සංරච්ඡාතය සදහා වෙරි වෙරොදක්',
                    ],
                ],

                'kids-collection' => [
                    'name' => 'ළමා එකතුව',

                    'options' => [
                        'title' => 'ළමා එකතුව',
                    ],
                ],

                'mens-collection' => [
                    'name' => 'පිරිමි එකතුව',

                    'options' => [
                        'title' => 'පිරිමි එකතුව',
                    ],
                ],

                'offer-information' => [
                    'content' => [
                        'title' => 'ඔබගේ 1 වොහුලේ මාරු කළඹාක් සහා කරනවො',
                    ],

                    'name' => 'පිලිකත් වොදත්',
                ],

                'services-content' => [
                    'description' => [
                        'emi-available-info' => 'මූලික ණය නොමැති EMI සහාය සිදු ලබා ගත හැකිය සියලුම ප්‍රමාණයේ ඉතිරි ක්‍රෙඩිට් කාඩ්පත් පමණි',
                        'free-shipping-info' => 'සියලුම ඇණවුම් මගින් නොමිලේ බෙදාහැරීම ලබා ගත හැකිය',
                        'product-replace-info' => 'ප්‍රතිශතයක් මාරු කිරීම සුරකින්නේ පහසුවෙන් ලබා ගත හැකිය!',
                        'time-support-info' => 'චැට් හා ඊමේල් මගින් ප්‍රමාණය සහාය ලබා ගත හැකි ප්‍රතිශතය 24/7',
                    ],

                    'name' => 'සේවාවෙන් අනුමත ප්‍රමාණය',

                    'title' => [
                        'emi-available' => 'EMI ලබා ගත හැකිය',
                        'free-shipping' => 'නොමිලේ බෙදාහැරීම',
                        'product-replace' => 'නිෂ්පාදනය ප්‍රතිශතයක් මාරු කිරීම',
                        'time-support' => '24/7 සහාය',
                    ],
                ],

                'top-collections' => [
                    'content' => [
                        'sub-title-1' => 'අපේ ආභර',
                        'sub-title-2' => 'අපේ ආභර',
                        'sub-title-3' => 'අපේ ආභර',
                        'sub-title-4' => 'අපේ ආභර',
                        'sub-title-5' => 'අපේ ආභර',
                        'sub-title-6' => 'අපේ ආභර',
                        'title' => 'අපේ නව එම්මොාසා සහා කරනවො',
                    ],

                    'name' => 'ඉහල ආභර',
                ],

                'womens-collection' => [
                    'name' => 'කාන්තා එකතුව',

                    'options' => [
                        'title' => 'කාන්තා එකතුව',
                    ],
                ],
            ],
        ],

        'user' => [
            'roles' => [
                'description' => 'මෙම භාවිතයට සියල්ලන්ට ප්‍රවේශයට හෝ වෙනස් සහායකට සහාය ඇත',
                'name' => 'පරිකෛටවර',
            ],

            'users' => [
                'name' => 'උදාවර',
            ],
        ],

        'sample-categories' => [
            'category-translation' => [
                '2' => [
                    'description' => '<p>පිරිමි</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'පිරිමි',
                    'slug' => 'mens',
                    'url-path' => 'men',
                ],

                '3' => [
                    'description' => '<p>දරුවන්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'දරුවන්',
                    'slug' => 'kids',
                    'url-path' => 'kids',
                ],

                '4' => [
                    'description' => '<p>කාන්තා</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'කාන්තා',
                    'slug' => 'womens',
                    'url-path' => 'woman',
                ],

                '5' => [
                    'description' => '<p>විධිමත් ඇඳුම්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'විධිමත් ඇඳුම්',
                    'slug' => 'formal-wear-men',
                    'url-path' => 'men/formal-wear-men',
                ],

                '6' => [
                    'description' => '<p>අනියම් ඇඳුම්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'අනියම් ඇඳුම්',
                    'slug' => 'casual-wear-men',
                    'url-path' => 'men/casual-wear-men',
                ],

                '7' => [
                    'description' => '<p>ක්‍රියාකාරී ඇඳුම්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ක්‍රියාකාරී ඇඳුම්',
                    'slug' => 'active-wear',
                    'url-path' => 'men/active-wear',
                ],

                '8' => [
                    'description' => '<p>පාවහන්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'පාවහන්',
                    'slug' => 'footwear',
                    'url-path' => 'men/footwear',
                ],

                '9' => [
                    'description' => '<p>ගැහැණු ලමා ඇඳුම්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ගැහැණු ලමා ඇඳුම්',
                    'slug' => 'formal-wear-female',
                    'url-path' => 'woman/formal-wear-female',
                ],

                '10' => [
                    'description' => '<p>පිරිමි ලමා ඇඳුම්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'පිරිමි ලමා ඇඳුම්',
                    'slug' => 'casual-wear-female',
                    'url-path' => 'woman/casual-wear-female',
                ],

                '11' => [
                    'description' => '<p>ගැහැණු ලමා පාවහන්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ගැහැණු ලමා පාවහන්',
                    'slug' => 'active-wear-female',
                    'url-path' => 'woman/active-wear-female',
                ],

                '12' => [
                    'description' => '<p>පිරිමි ලමා පාවහන්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'පිරිමි ලමා පාවහන්',
                    'slug' => 'footwear-female',
                    'url-path' => 'woman/footwear-female',
                ],

                '13' => [
                    'description' => '<p>විධිමත් ඇඳුම්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => 'Girls Clothing',
                    'name' => 'විධිමත් ඇඳුම්',
                    'slug' => 'girls-clothing',
                    'url-path' => 'kids/girls-clothing',
                ],

                '14' => [
                    'description' => '<p>අනියම් ඇඳුම්</p>',
                    'meta-description' => 'Boys Fashion',
                    'meta-keywords' => '',
                    'meta-title' => 'Boys Clothing',
                    'name' => 'අනියම් ඇඳුම්',
                    'slug' => 'boys-clothing',
                    'url-path' => 'kids/boys-clothing',
                ],

                '15' => [
                    'description' => '<p>ක්‍රියාකාරී ඇඳුම්</p>',
                    'meta-description' => 'Girls Fashionable Footwear Collection',
                    'meta-keywords' => '',
                    'meta-title' => 'Girls Footwear',
                    'name' => 'ක්‍රියාකාරී ඇඳුම්',
                    'slug' => 'girls-footwear',
                    'url-path' => 'kids/girls-footwear',
                ],

                '16' => [
                    'description' => '<p>පාවහන්</p>',
                    'meta-description' => 'Boys Stylish Footwear Collection',
                    'meta-keywords' => '',
                    'meta-title' => 'Boys Footwear',
                    'name' => 'පාවහන්',
                    'slug' => 'boys-footwear',
                    'url-path' => 'kids/boys-footwear',
                ],

                '17' => [
                    'description' => '<p>සුවතාව</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'සුවතාව',
                    'slug' => 'wellness',
                    'url-path' => 'wellness',
                ],

                '18' => [
                    'description' => '<p>බාගත කළ හැකි යෝග පාඩම්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'බාගත කළ හැකි යෝග පාඩම්',
                    'slug' => 'downloadable-yoga-tutorial',
                    'url-path' => 'wellness/downloadable-yoga-tutorial',
                ],

                '19' => [
                    'description' => '<p>ඊ-පොත්</p>',
                    'meta-description' => 'Books Collection',
                    'meta-keywords' => '',
                    'meta-title' => 'Books Collection',
                    'name' => 'ඊ-පොත්',
                    'slug' => 'e-books',
                    'url-path' => 'wellness/e-books',
                ],

                '20' => [
                    'description' => '<p>චිත්‍රපට පාස්</p>',
                    'meta-description' => 'Immerse yourself in the magic of 10 movies each month without extra charges. Valid nationwide with no blackout dates, this pass offers exclusive perks and concession discounts, making it a must-have for movie enthusiasts.',
                    'meta-keywords' => '',
                    'meta-title' => 'CineXperience Monthly Movie Pass',
                    'name' => 'චිත්‍රපට පාස්',
                    'slug' => 'movie-pass',
                    'url-path' => 'wellness/movie-pass',
                ],

                '21' => [
                    'description' => '<p>වෙන්කිරීම්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'වෙන්කිරීම්',
                    'slug' => 'bookings',
                    'url-path' => '',
                ],

                '22' => [
                    'description' => '<p>හමුවීම් වෙන්කිරීම</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'හමුවීම් වෙන්කිරීම',
                    'slug' => 'appointment-booking',
                    'url-path' => '',
                ],

                '23' => [
                    'description' => '<p>උත්සව වෙන්කිරීම</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'උත්සව වෙන්කිරීම',
                    'slug' => 'event-booking',
                    'url-path' => '',
                ],

                '24' => [
                    'description' => '<p>ප්‍රජා ශාලා වෙන්කිරීම්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ප්‍රජා ශාලා වෙන්කිරීම්',
                    'slug' => 'community-hall-bookings',
                    'url-path' => '',
                ],

                '25' => [
                    'description' => '<p>මේස වෙන්කිරීම</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'මේස වෙන්කිරීම',
                    'slug' => 'table-booking',
                    'url-path' => '',
                ],

                '26' => [
                    'description' => '<p>කුලී වෙන්කිරීම</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'කුලී වෙන්කිරීම',
                    'slug' => 'rental-booking',
                    'url-path' => '',
                ],

                '27' => [
                    'description' => '<p>ඉලෙක්ට්‍රොනික්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ඉලෙක්ට්‍රොනික්',
                    'slug' => 'electronics',
                    'url-path' => '',
                ],

                '28' => [
                    'description' => '<p>ජංගම දුරකතන සහ උපාංග</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ජංගම දුරකතන සහ උපාංග',
                    'slug' => 'mobile-phones-accessories',
                    'url-path' => '',
                ],

                '29' => [
                    'description' => '<p>ලැප්ටොප් සහ ටැබ්ලට්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ලැප්ටොප් සහ ටැබ්ලට්',
                    'slug' => 'laptops-tablets',
                    'url-path' => '',
                ],

                '30' => [
                    'description' => '<p>ශ්‍රව්‍ය උපාංග</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ශ්‍රව්‍ය උපාංග',
                    'slug' => 'audio-devices',
                    'url-path' => '',
                ],

                '31' => [
                    'description' => '<p>ස්මාර්ට් හෝම් සහ ස්වයංක්‍රීයකරණය</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ස්මාර්ට් හෝම් සහ ස්වයංක්‍රීයකරණය',
                    'slug' => 'smart-home-automation',
                    'url-path' => '',
                ],

                '32' => [
                    'description' => '<p>ගෘහ භාණ්ඩ</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ගෘහ භාණ්ඩ',
                    'slug' => 'household',
                    'url-path' => '',
                ],

                '33' => [
                    'description' => '<p>කුස්සියට උපකරණ</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'කුස්සියට උපකරණ',
                    'slug' => 'kitchen-appliances',
                    'url-path' => '',
                ],

                '34' => [
                    'description' => '<p>පිසීම් බඩුන් සහ ආහාර</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'පිසීම් බඩුන් සහ ආහාර',
                    'slug' => 'cookware-dining',
                    'url-path' => '',
                ],

                '35' => [
                    'description' => '<p>ගෘහ භාණ්ඩ සහ සැරසිලි</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ගෘහ භාණ්ඩ සහ සැරසිලි',
                    'slug' => 'furniture-decor',
                    'url-path' => '',
                ],

                '36' => [
                    'description' => '<p>පිරිසිදු කිරීමේ ද්‍රව්‍ය</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'පිරිසිදු කිරීමේ ද්‍රව්‍ය',
                    'slug' => 'cleaning-supplies',
                    'url-path' => '',
                ],

                '37' => [
                    'description' => '<p>පොත් සහ ලිපි ද්‍රව්‍ය</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ලිපි ද්‍රව්‍ය',
                    'slug' => 'books-stationery',
                    'url-path' => '',
                ],

                '38' => [
                    'description' => '<p>ප්‍රබන්ධ සහ ප්‍රබන්ධ නොවන පොත්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'ප්‍රබන්ධ සහ ප්‍රබන්ධ නොවන පොත්',
                    'slug' => 'fiction-non-fiction-books',
                    'url-path' => '',
                ],

                '39' => [
                    'description' => '<p>අධ්‍යාපනික සහ විද්‍යාත්මක</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'අධ්‍යාපනික සහ විද්‍යාත්මක',
                    'slug' => 'educational-academic',
                    'url-path' => '',
                ],

                '40' => [
                    'description' => '<p>කාර්යාල සැපයුම්</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'කාර්යාල සැපයුම්',
                    'slug' => 'office-supplies',
                    'url-path' => '',
                ],

                '41' => [
                    'description' => '<p>කලා සහ අත්කම් ද්‍රව්‍ය</p>',
                    'meta-description' => '',
                    'meta-keywords' => '',
                    'meta-title' => '',
                    'name' => 'කලා සහ අත්කම් ද්‍රව්‍ය',
                    'slug' => 'art-craft-materials',
                    'url-path' => '',
                ],
            ],
        ],
    ],

    'installer' => [
        'middleware' => [
            'already-installed' => 'අප්ලිකේෂනය පුවතිම ස්෠ාපිත වෙලා සිටි.',
        ],

        'index' => [
            'create-administrator' => [
                'admin' => 'පරිපාලක',
                'bagisto' => 'බැගිස්ටෝ',
                'confirm-password' => 'මුරපදය තහවුරු කරන්න',
                'email' => 'ඊමේල්',
                'email-address' => 'admin@example.com',
                'password' => 'මුරපදය',
                'title' => 'පරිපාලකයකු සාදන්න',
            ],

            'environment-configuration' => [
                'algerian-dinar' => 'ඇල්ජීරියානු ඩිනාරය (DZD)',
                'allowed-currencies' => 'සමානව වල් මුදල්',
                'allowed-locales' => 'සමානව පිහිටවන ස්ථාන',
                'application-name' => 'යෙදුම් නම',
                'argentine-peso' => 'ආර්ජෙන්ටින් පේසෝ (ARS)',
                'australian-dollar' => 'ඕස්ට්‍රේලියානු ඩොලර (AUD)',
                'bagisto' => 'බැගිස්ටෝ',
                'bangladeshi-taka' => 'බංග්ලාදේශ ටාකා (BDT)',
                'bahraini-dinar' => 'බහරේන් ඩිනාර් (BHD)',
                'brazilian-real' => 'බ්‍රසීලියානු රියල් (BRL)',
                'british-pound-sterling' => 'බ්‍රිතාන්‍ය පවුම් (GBP)',
                'burundian-franc' => 'බුරුන්දි ෆ්‍රෑන්ක් (BIF)',
                'canadian-dollar' => 'කැනඩියානු ඩොලර (CAD)',
                'cfa-franc-bceao' => 'CFA ෆ්‍රෑන්ක් BCEAO (XOF)',
                'cfa-franc-beac' => 'CFA ෆ්‍රෑන්ක් BEAC (XAF)',
                'chilean-peso' => 'චිලීයානු පේසෝ (CLP)',
                'chinese-yuan' => 'චීන යුආන් (CNY)',
                'colombian-peso' => 'කොලොම්බියානු පේසෝ (COP)',
                'congolese-franc' => 'කොංගෝ ෆ්‍රෑන්ක් (CDF)',
                'czech-koruna' => 'චෙක් කොරුන (CZK)',
                'danish-krone' => 'ඩැනිෂ් ක්රෝන් (DKK)',
                'database-connection' => 'දත්ත අන්තර්ගතය',
                'database-hostname' => 'දත්ත ඩාතමින් නම',
                'database-name' => 'දත්ත නම',
                'database-password' => 'දත්ත මුරපදය',
                'database-port' => 'දත්ත අගය',
                'database-prefix' => 'දත්ත උඩුගත ප්‍රාම්පදාය',
                'database-prefix-help' => 'පෙරනිමිය 4 අක්ෂර දිගක් විය යුතු අතර, අක්ෂර, සංඛ්‍යා සහ අඩු රේඛා පමණක් අඩංගු විය හැක.',
                'database-username' => 'දත්ත පරිශීලක නම',
                'default-currency' => 'ස්ථඳන වර්ගය',
                'default-locale' => 'ස්ථඳන භාෂාව',
                'default-timezone' => 'ස්ථඳන වේලාවේ කලාපය',
                'default-url' => 'ස්ථඳන URL',
                'default-url-link' => 'https://localhost',
                'egyptian-pound' => 'ඊජිප්තු පවුම් (EGP)',
                'euro' => 'යුරෝ (EUR)',
                'fijian-dollar' => 'ෆීජියන් ඩොලර (FJD)',
                'hong-kong-dollar' => 'හොංකොං ඩොලර (HKD)',
                'hungarian-forint' => 'හන්ගේරියානු ෆෝරින්ට් (HUF)',
                'indian-rupee' => 'ඉන්දියානු රුපියල් (INR)',
                'indonesian-rupiah' => 'ඉන්දුනීසියානු රුපියාව (IDR)',
                'israeli-new-shekel' => 'ඊශ්‍රායල නව ශෙකල් (ILS)',
                'japanese-yen' => 'ජපන් යෙන් (JPY)',
                'jordanian-dinar' => 'ජෝර්දාන් ඩිනාරය (JOD)',
                'kazakhstani-tenge' => 'කසක් ටෙන්ග් (KZT)',
                'kenyan-shilling' => 'කෙන්යානු ශිලිං (KES)',
                'kuwaiti-dinar' => 'කුවේට් ඩිනාරය (KWD)',
                'lebanese-pound' => 'ලෙබනිස් පවුම් (LBP)',
                'libyan-dinar' => 'ලිබියානු ඩිනාරය (LYD)',
                'malaysian-ringgit' => 'මැලේසියානු රින්ගිට් (MYR)',
                'mauritian-rupee' => 'මොරිෂියානු රුපියාව (MUR)',
                'mexican-peso' => 'මෙක්සිකානු පේසෝ (MXN)',
                'moroccan-dirham' => 'මොරොක්කානු ඩිර්හාම් (MAD)',
                'mysql' => 'MySQL',
                'mariadb' => 'MariaDB',
                'postgresql' => 'PostgreSQL',
                'nepalese-rupee' => 'නේපාල් රුපියල් (NPR)',
                'new-taiwan-dollar' => 'නව තායිවාන් ඩොලර (TWD)',
                'new-zealand-dollar' => 'නවසීලන්ත ඩොලර (NZD)',
                'nigerian-naira' => 'නයිජීරියානු නයිරා (NGN)',
                'norwegian-krone' => 'නොර්වීජියානු ක්රෝන් (NOK)',
                'omani-rial' => 'ඔමානි රියාල් (OMR)',
                'pakistani-rupee' => 'පාකිස්ථානා රුපියල් (PKR)',
                'panamanian-balboa' => 'පැනමානියානු බැල්බෝවා (PAB)',
                'paraguayan-guarani' => 'පැරගුවේනියානු ගුවාරනි (PYG)',
                'peruvian-nuevo-sol' => 'පේරුවියානු නව සෝල් (PEN)',
                'pgsql' => 'PgSQL',
                'philippine-peso' => 'පිලිපීන පේසෝ (PHP)',
                'polish-zloty' => 'පොලන්ත ස්ලොටි (PLN)',
                'qatari-rial' => 'කටාර් රියාල් (QAR)',
                'romanian-leu' => 'රුමේනියානු ලේ (RON)',
                'russian-ruble' => 'රුසියානු රූබල් (RUB)',
                'rwandan-franc' => 'රුවන්ඩා ෆ්‍රෑන්ක් (RWF)',
                'saudi-riyal' => 'සවුදි රියාල් (SAR)',
                'select-timezone' => 'වේලා කලාපය තෝරන්න',
                'singapore-dollar' => 'සිංගප්පූරු ඩොලර (SGD)',
                'somali-shilling' => 'සෝමාලියානු ශිලිං (SOS)',
                'south-african-rand' => 'දකුණු අප්රිකානු රැන්ඩ් (ZAR)',
                'south-korean-won' => 'දකුණු කොරියානු වොන් (KRW)',
                'south-sudanese-pound' => 'දකුණු සුඩාන පවුම් (SSP)',
                'sqlsrv' => 'SQLSRV',
                'sri-lankan-rupee' => 'ශ්‍රී ලංකා රුපියල් (LKR)',
                'swedish-krona' => 'ස්වීඩන් ක්රෝන් (SEK)',
                'swiss-franc' => 'ස්විස් ෆ්රෑන්ක් (CHF)',
                'tanzanian-shilling' => 'ටැන්සානියානු ශිලිං (TZS)',
                'thai-baht' => 'තායි බාත් (THB)',
                'title' => 'සෙවුම් අතුරුදහන්',
                'tunisian-dinar' => 'ටියුනීසියානු ඩිනාරය (TND)',
                'turkish-lira' => 'තුර්කි ලිරා (TRY)',
                'ugandan-shilling' => 'උගන්ඩා ශිලිං (UGX)',
                'ukrainian-hryvnia' => 'යුක්රේනියානු හ්‍රිව්නියා (UAH)',
                'united-arab-emirates-dirham' => 'එක්සත් අරාබිය ඩිරුම් (AED)',
                'united-states-dollar' => 'එක්සත් ජනපදය ඩොලර (USD)',
                'uzbekistani-som' => 'උස්බෙකිස්ථාන සම් (UZS)',
                'venezuelan-bolívar' => 'වෙනෙස්වීලාන් බොලිවාර් (VES)',
                'vietnamese-dong' => 'වියට්නාමි ඩොන් (VND)',
                'warning-message' => 'අවධානයෙන්! ඔබගේ පෙරනිමි පද්ධති භාෂාව සහ පෙරනිමි මුදල් සැකසුම් ස්ථිර වේ සහ ඒවා එක් වරක් සකස් කරන ලද පසු වෙනස් කළ නොහැක.',
                'zambian-kwacha' => 'සැම්බියාව් ක්වාච් (ZMW)',
            ],

            'sample-products' => [
                'no' => 'නැහැ',
                'note' => 'සටහන: සුචිගත කිරීමේ කාලය තෝරාගත් ස්ථාන සංඛ්‍යාව මත රඳා පවතී. මෙම ක්‍රියාවලිය සම්පූර්ණ කිරීමට මිනිත්තු 2ක් දක්වා ගත විය හැක. ඔබ තවත් ස්ථාන එක් කරනවා නම්, සේවාදායකය සහ PHP සැකසුම්වල උපරිම ක්‍රියාත්මක කිරීමේ කාලය වැඩි කිරීමට උත්සාහ කරන්න, නැතහොත් ඉල්ලීමේ කාලය ඉක්මවා යාම වැළැක්වීමට අපගේ CLI ස්ථාපකය භාවිතා කරන්න.',
                'sample-products' => 'සාම්පල නිෂ්පාදන',
                'title' => 'සාම්පල නිෂ්පාදන',
                'yes' => 'ඔව්',
            ],

            'installation-processing' => [
                'bagisto' => 'Bagisto ස්තුරාකුල',
                'bagisto-info' => 'දත්ත වගකාගකක් සාදනු ඇති වී, මෙමගේ කුම වේදයන්ද කතාමතා වේදිය',
                'title' => 'ස්තුරාකුල',
            ],

            'installation-completed' => [
                'admin-panel' => 'පරිපාල පැනල්',
                'bagisto-forums' => 'Bagisto සංස්ථාගත',
                'customer-panel' => 'ප්‍රභාණ්ඩ පැනල්',
                'explore-bagisto-extensions' => 'Bagisto ප්‍රභාණ ව්‍යාකරණ',
                'title' => 'ස්තුරාකුල සම්තුදාව',
                'title-info' => 'Bagisto ඔබගේ පද්ධතියට සහාභයාගීත.',
            ],

            'ready-for-installation' => [
                'create-database-tables' => 'දත්ත ගබඩා වගු නිර්මාණය කරන්',
                'drop-existing-tables' => 'පවතින වගු මකන්න',
                'install' => 'ස්තුරාකුල',
                'install-info' => 'උත්සහාභාවයක් සඳහා Bagisto',
                'install-info-button' => 'පහත ඇතුලත් කිරීමට ක්රම කරන්න',
                'populate-database-tables' => 'දත්ත වගකාගකක් සිටුවනවා',
                'start-installation' => 'ස්තුරාකුල ආරම්භය',
                'title' => 'ස්තුරාකුල සූදාංශයට',
            ],

            'start' => [
                'language' => 'ස්ථාපන විශාරද භාෂාව',
                'locale' => 'දේශීය',
                'main' => 'ආරම්භක',
                'select-locale' => 'Locale තෝරන්න',
                'title' => 'ඔබේ Bagisto ස්ථාපනය',
                'welcome-title' => 'Bagisto වෙත සාදරයෙන් පිළිගනිමු.',
            ],

            'server-requirements' => [
                'calendar' => 'දාර්තකය',
                'ctype' => 'ctype',
                'curl' => 'cURL',
                'dom' => 'DOM',
                'fileinfo' => 'ගොනු තොරතුරු',
                'filter' => 'පෙරභාවන',
                'gd' => 'GD',
                'hash' => 'ඉතුරු',
                'intl' => 'Intl',
                'json' => 'JSON',
                'mbstring' => 'mbstring',
                'openssl' => 'OpenSSL',
                'pcre' => 'pcre',
                'pdo' => 'pdo',
                'php' => 'PHP',
                'php-version' => ':version හෝ ඉහළ',
                'session' => 'සැසුවේ',
                'title' => 'සේවාකාරී අැතශීරී',
                'tokenizer' => 'Tokenizer',
                'xml' => 'XML',
            ],

            'arabic' => 'අරාබි',
            'back' => 'ආපනය',
            'bagisto' => 'බැගිස්ටෝ',
            'bagisto-info' => 'සමුදුසමින් ව්‍යාක්රණය',
            'bagisto-logo' => 'Bagisto ලෝගො',
            'bengali' => 'බෙංගාලි',
            'catalan' => 'කැටලන්',
            'chinese' => 'චීන',
            'chinese-traditional' => 'චීන (සාම්ප්‍රදායික)',
            'continue' => 'ඉදිරිපත්',
            'dutch' => 'ලන්දේසි',
            'english' => 'ඉංග්රීසි',
            'french' => 'ප්රංශ',
            'german' => 'ජර්මානු',
            'hebrew' => 'හෙබ්රෙව්',
            'hindi' => 'හින්දි',
            'indonesian' => 'ඉන්දුනීසියානු',
            'installation-description' => 'Bagisto ස්ථාපනය සාමාන්‍යයෙන් කිහිපයක් පියවරට යටත් වේ. මෙන්න Bagisto සඳහා ස්ථාපන ක්රියාවලියේ සාමාන්ය දෘෂ්ටියක්',
            'installation-info' => 'අපට ඔබ මෙතා බලන්නේ සුමුදුසමින්!',
            'installation-title' => 'ස්තුරාකුල සහාභ',
            'italian' => 'ඉතාලි',
            'japanese' => 'ජපන්',
            'persian' => 'පර්සියානු',
            'polish' => 'පෝලන්ත',
            'portuguese' => 'බ්රසීලියානු පෘතුගීසි',
            'romanian' => 'රොමේනියානු',
            'russian' => 'රුසියානු',
            'sinhala' => 'සිංහල',
            'spanish' => 'ස්පාඤ්ඤ',
            'swahili' => 'ස්වාහිලි',
            'title' => 'Bagisto ස්තුරාකුල',
            'turkish' => 'තුර්කි',
            'ukrainian' => 'යුක්රේනියානු',
            'webkul' => 'වෙබ්කුල්',
        ],
    ],
];
