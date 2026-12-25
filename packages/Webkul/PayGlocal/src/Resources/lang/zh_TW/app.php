<?php

return [
    'description' => '透過 PayGlocal 以信用卡或金融卡安全付款。',
    'title' => 'PayGlocal',

    'response' => [
        'cart-not-found' => '找不到購物車，或購物車無效。',
        'order-creation-failed' => '付款成功，但無法建立訂單。請聯絡客服。',
        'payment-cancelled' => '付款已取消。',
        'payment-failed' => '付款失敗，請再試一次。',
        'payment-pending' => '您的 PayGlocal 付款仍在處理中。 請完成或稍等一下，然後重新檢查。',
        'payment-success' => '付款已成功完成。',
        'provide-credentials' => '請提供有效的 PayGlocal 憑證。',
        'supported-currency-error' => '貨幣 :currency 不受支援。支援的貨幣有: :supportedCurrencies.',
        'transaction-not-found' => '找不到此付款的 PayGlocal 交易。',
        'verification-failed' => '無法驗證此付款。',
    ],
];
