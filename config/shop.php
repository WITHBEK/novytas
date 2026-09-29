<?php

return [
    'delivery_fee' => (int) env('SHOP_DELIVERY_FEE', 0),
    // How long checkout holds stock for an unpaid order before it expires.
    'reservation_minutes' => (int) env('SHOP_RESERVATION_MINUTES', 30),
];
