<?php

// Catalog labels rendered on the server (enums, units) for the storefront
// and the admin panel. Keep the same keys in lang/uk/catalog.php — a test
// enforces it.

return [
    'product_type' => [
        'coffee' => 'Кофе',
        'drip' => 'Дрип-кофе',
        'capsule' => 'Капсулы',
        'tea' => 'Чай',
        'accessory' => 'Аксессуар',
        'bundle' => 'Набор',
        'grocery' => 'Продукты',
    ],

    'roast_level' => [
        'light' => 'Светлая',
        'medium_light' => 'Средне-светлая',
        'medium' => 'Средняя',
        'medium_dark' => 'Средне-тёмная',
        'dark' => 'Тёмная',
    ],

    // The ends of the taste scales in words, for the assistant's search.
    'taste_words' => [
        'acidity' => ['low' => 'низкая кислотность, не кислый', 'high' => 'яркая кислотность, с кислинкой'],
        'body' => ['low' => 'лёгкое тело', 'high' => 'плотное, насыщенное тело'],
        'sweetness' => ['low' => 'почти без сладости', 'high' => 'выраженная сладость'],
        'bitterness' => ['low' => 'без горечи, мягкий', 'high' => 'выраженная горечь, крепкий'],
    ],

    'availability' => [
        'in_stock' => 'В наличии',
        'roast_to_order' => 'Обжарим под заказ',
        'on_order' => 'Под заказ',
        'out_of_stock' => 'Нет в наличии',
    ],

    'unit' => [
        'g' => 'Граммы (вес)',
        'ml' => 'Миллилитры (объём)',
    ],

    // Net quantity of a pack.
    'quantity' => [
        'g' => ':value г',
        'kg' => ':value кг',
        'ml' => ':value мл',
        'l' => ':value л',
    ],

    // Nutrition facts.
    'nutrition' => [
        'kj' => ':value кДж',
        'kcal' => ':value ккал',
        'grams' => ':value г',
    ],

    'altitude' => ':value м',

    // Pseudo-attributes of the catalog filters.
    'filters' => [
        'roast' => 'Обжарка',
        'price_between' => ':from–:to ₴',
        'price_from' => 'от :from ₴',
        'price_to' => 'до :to ₴',
    ],
];
