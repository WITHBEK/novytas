<?php

$list = fn (?string $value) => array_values(array_filter(array_map('trim', explode(',', (string) $value))));

return [
    'show_product_availability' => env('STORE_SHOW_PRODUCT_AVAILABILITY', true),

    // Company profile (Новитас ХХК танилцуулга, 2026). Override per environment in .env.
    'company' => [
        'name' => 'Новитас ХХК',
        'name_en' => 'Novytas LLC',
        'founded' => 2019,
        'registration' => env('STORE_REGISTRATION_NO', '6449808'),
        'tagline' => 'Таны эрүүл мэндийн найдвартай түнш',
        'contact_person' => env('STORE_CONTACT_PERSON', 'Ц. Номин-Эрдэнэ'),
        'contact_role' => env('STORE_CONTACT_ROLE', 'Гүйцэтгэх захирал'),
    ],
    'phones' => $list(env('STORE_PHONES', '+976 99034752, +976 72225222')),
    'email' => env('STORE_EMAIL', 'Novytas8383@gmail.com'),
    'address' => env('STORE_ADDRESS', 'Монгол Улс, Улаанбаатар хот, Сүхбаатар дүүрэг, 73/6-42'),
    'hours' => env('STORE_HOURS'),
    'website' => env('STORE_WEBSITE', 'https://www.novytas.mn'),
    'facebook' => env('STORE_FACEBOOK_URL'),

    'map' => [
        // Maps Embed API key. Restrict it in Google Cloud to the Maps Embed API and your site's HTTP referrers.
        'key' => env('GOOGLE_MAPS_API_KEY'),
        // Place name or "lat,lng". Defaults to the street address.
        'query' => env('GOOGLE_MAPS_QUERY'),
    ],
];
