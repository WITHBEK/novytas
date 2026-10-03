<?php

return [
    // 'qpay' takes real payments; anything else (default 'disabled') keeps checkout open but shows payment as unavailable.
    'driver' => env('PAYMENT_DRIVER', 'disabled'),
    'qpay' => [
        'environment' => env('QPAY_ENV', 'production'),
        'base_url' => env('QPAY_BASE_URL', env('QPAY_ENV', 'production') === 'production' ? 'https://merchant.qpay.mn' : 'https://merchant-sandbox.qpay.mn'),
        'client_id' => env('QPAY_CLIENT_ID'),
        'client_secret' => env('QPAY_CLIENT_SECRET'),
        'invoice_code' => env('QPAY_INVOICE_CODE'),
        'callback_url' => env('QPAY_CALLBACK_URL'),
        // Signs callback URLs. Falls back to APP_KEY; set it before go-live and never change it while invoices are open.
        'callback_secret' => env('QPAY_CALLBACK_SECRET'),
        'timeout' => (int) env('QPAY_TIMEOUT', 15),
    ],
];
