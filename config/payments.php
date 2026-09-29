<?php

return [
    'driver' => env('PAYMENT_DRIVER', env('APP_ENV') === 'production' ? 'disabled' : 'fake'),
    'qpay' => [
        'environment' => env('QPAY_ENV', 'sandbox'),
        'base_url' => env('QPAY_BASE_URL', env('QPAY_ENV', 'sandbox') === 'production' ? 'https://merchant.qpay.mn' : 'https://merchant-sandbox.qpay.mn'),
        'client_id' => env('QPAY_CLIENT_ID'),
        'client_secret' => env('QPAY_CLIENT_SECRET'),
        'invoice_code' => env('QPAY_INVOICE_CODE'),
        'callback_url' => env('QPAY_CALLBACK_URL'),
        'timeout' => (int) env('QPAY_TIMEOUT', 15),
    ],
];
