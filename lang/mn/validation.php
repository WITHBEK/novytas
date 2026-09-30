<?php

/*
 * Mongolian validation messages. Rules the app does not use fall back to English (lang/en is the
 * framework default), so only commonly used rules are listed here.
 */
return [
    'accepted' => ':attribute-г зөвшөөрөх шаардлагатай.',
    'array' => ':attribute буруу форматтай байна.',
    'boolean' => ':attribute тийм эсвэл үгүй байх ёстой.',
    'confirmed' => ':attribute давтан оруулсантай таарахгүй байна.',
    'date' => ':attribute огноо буруу байна.',
    'dimensions' => ':attribute зургийн хэмжээ хэт том байна (6000px хүртэл).',
    'email' => 'Имэйл хаяг буруу байна.',
    'exists' => 'Сонгосон :attribute олдсонгүй.',
    'extensions' => ':attribute JPG, PNG эсвэл WebP файл байх ёстой.',
    'file' => ':attribute файл байх ёстой.',
    'image' => ':attribute зураг байх ёстой (JPG, PNG, WebP).',
    'in' => 'Сонгосон :attribute буруу байна.',
    'integer' => ':attribute бүхэл тоо байх ёстой.',
    'max' => [
        'array' => ':attribute :max-аас олон байж болохгүй.',
        'file' => ':attribute :max KB-аас бага хэмжээтэй байх ёстой (10MB хүртэл).',
        'numeric' => ':attribute :max-аас их байж болохгүй.',
        'string' => ':attribute :max тэмдэгтээс урт байж болохгүй.',
    ],
    'mimes' => ':attribute JPG, PNG эсвэл WebP файл байх ёстой.',
    'min' => [
        'array' => ':attribute хамгийн багадаа :min байх ёстой.',
        'file' => ':attribute хамгийн багадаа :min KB байх ёстой.',
        'numeric' => ':attribute :min-ээс багагүй байх ёстой.',
        'string' => ':attribute хамгийн багадаа :min тэмдэгт байх ёстой.',
    ],
    'numeric' => ':attribute тоо байх ёстой.',
    'regex' => ':attribute буруу форматтай байна.',
    'required' => ':attribute талбарыг бөглөнө үү.',
    'required_if' => ':attribute талбарыг бөглөнө үү.',
    'required_with' => ':attribute талбарыг бөглөнө үү.',
    'string' => ':attribute текст байх ёстой.',
    'unique' => 'Энэ :attribute аль хэдийн бүртгэгдсэн байна.',
    'uploaded' => ':attribute оруулж чадсангүй. Файл хэт том (серверийн хязгаараас их) эсвэл гэмтсэн байж магадгүй. 10MB-аас бага зураг сонгоно уу.',
    'url' => ':attribute холбоос буруу байна.',

    'attributes' => [
        'name' => 'нэр', 'name_mn' => 'нэр', 'name_en' => 'англи нэр', 'email' => 'имэйл', 'phone' => 'утас',
        'password' => 'нууц үг', 'username' => 'нэвтрэх нэр', 'category_id' => 'ангилал', 'brand_id' => 'брэнд',
        'sku' => 'барааны код', 'slug' => 'холбоос', 'price' => 'үнэ', 'compare_price' => 'хуучин үнэ',
        'stock_quantity' => 'нөөц', 'model' => 'загвар', 'sort_order' => 'эрэмбэ', 'image' => 'зураг',
        'images' => 'зураг', 'images.*' => 'зураг', 'logo' => 'лого', 'is_active' => 'төлөв',
        'description_mn' => 'тайлбар', 'short_description_mn' => 'товч тайлбар', 'address' => 'хаяг',
        'quantity' => 'тоо ширхэг', 'parent_id' => 'дээд ангилал', 'country' => 'улс', 'website' => 'вэбсайт',
        'alt_mn' => 'зургийн тайлбар', 'status' => 'төлөв', 'note' => 'тэмдэглэл',
    ],
];
