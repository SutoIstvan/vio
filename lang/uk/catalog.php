<?php

// Catalog labels rendered on the server (enums, units) for the storefront
// and the admin panel. Keep the same keys in lang/ru/catalog.php — a test
// enforces it.

return [
    'product_type' => [
        'coffee' => 'Кава',
        'drip' => 'Дріп-кава',
        'capsule' => 'Капсули',
        'tea' => 'Чай',
        'accessory' => 'Аксесуар',
        'bundle' => 'Набір',
        'grocery' => 'Продукти',
    ],

    'roast_level' => [
        'light' => 'Світле',
        'medium_light' => 'Середньо-світле',
        'medium' => 'Середнє',
        'medium_dark' => 'Середньо-темне',
        'dark' => 'Темне',
    ],

    // The ends of the taste scales in words, for the assistant's search.
    'taste_words' => [
        'acidity' => ['low' => 'низька кислотність, не кисла', 'high' => 'яскрава кислотність, з кислинкою'],
        'body' => ['low' => 'легке тіло', 'high' => 'щільне, насичене тіло'],
        'sweetness' => ['low' => 'майже без солодкості', 'high' => 'виразна солодкість'],
        'bitterness' => ['low' => 'без гіркоти, м\'яка', 'high' => 'виразна гіркота, міцна'],
    ],

    'availability' => [
        'in_stock' => 'В наявності',
        'roast_to_order' => 'Обсмажимо під замовлення',
        'on_order' => 'Під замовлення',
        'out_of_stock' => 'Немає в наявності',
    ],

    'unit' => [
        'g' => 'Грами (вага)',
        'ml' => 'Мілілітри (об\'єм)',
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
        'roast' => 'Обсмаження',
        'price_between' => ':from–:to ₴',
        'price_from' => 'від :from ₴',
        'price_to' => 'до :to ₴',
    ],
];
