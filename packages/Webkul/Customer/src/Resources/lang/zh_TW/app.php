<?php

return [
    'validations' => [
        'allowed-country' => [
            'not-allowed' => '本商店不接受所選國家/地區的地址。',
        ],

        'captcha' => [
            'captcha' => '出問題了! 請再試一次.',
            'required' => '請選擇驗證碼',
        ],

        'vat-id' => [
            'invalid-format' => '無效的稅號格式',
        ],
    ],
];
