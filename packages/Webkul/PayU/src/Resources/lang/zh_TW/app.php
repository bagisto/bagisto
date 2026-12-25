<?php

return [
    'description' => '透過PayU使用信用卡、簽帳金融卡、網上銀行、UPI和錢包安全付款',
    'title' => 'PayU',

    'redirect' => [
        'click-if-not-redirected' => '點選此處繼續',
        'please-wait' => '請稍候，我們正在將您重定向到付款閘道器...',
        'redirect-message' => '如果您沒有自動重定向，請點選下面的按鈕。',
        'redirecting' => '正在重定向到PayU...',
        'redirecting-to-payment' => '正在重定向到PayU付款',
        'secure-payment' => '安全付款閘道器',
    ],

    'response' => [
        'cart-not-found' => '未找到購物車。請重試。',
        'hash-mismatch' => '付款驗證失敗。雜湊不匹配。',
        'invalid-transaction' => '無效交易。請重試。',
        'order-creation-failed' => '建立訂單失敗。請聯絡支援。',
        'payment-already-processed' => '付款已處理。',
        'payment-cancelled' => '付款已取消。您可以重試。',
        'payment-failed' => '付款失敗。請重試。',
        'payment-success' => '付款成功完成！',
        'provide-credentials' => '請在管理面板中設定PayU商戶金鑰和Salt。',
        'supported-currency-error' => '貨幣 :currency 不受支援。支援的貨幣有: :supportedCurrencies.',
    ],
];
