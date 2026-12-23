<?php

// Document titles and meta descriptions, rendered on the server (laravel/head).
// Keep the same keys in lang/ru/seo.php — a test enforces it.

return [
    'home' => [
        'title' => 'Vio — кава, сири, солодощі та бакалія з доставкою по Україні',
        'description' => 'Кава, сири й вершкове масло, шоколад і солодощі, оливкова олія, макарони, крупи та консерви: доставка Новою поштою за 1–2 дні, оплата карткою або при отриманні.',
    ],

    'catalog' => [
        'heading' => 'Каталог',
        'title' => 'Каталог — кава, шоколад, сири, оливкова олія та інші продукти з доставкою',
        'description' => 'Шоколад і солодощі, сири й масло, оливкова олія, макарони й крупи, консерви, кава: доставка Новою поштою за 1–2 дні.',
    ],

    'category' => [
        'title' => ':name — купити в Україні, ціна від :price',
        'title_without_price' => ':name — купити в Україні',
        'description' => ':name з доставкою по Україні від :price ✓ Нова пошта 1–2 дні ✓ Оплата карткою або при отриманні',
    ],

    'product' => [
        'title_coffee' => ':name — купити каву :weight',
        'title' => ':name — купити з доставкою по Україні',
        'description_coffee' => ':name від :price ✓ Свіжа обсмажка щотижня ✓ Доставка Новою поштою 1–2 дні ✓ Оплата карткою або при отриманні',
        'description' => ':name від :price ✓ Доставка Новою поштою 1–2 дні ✓ Оплата карткою або при отриманні',
    ],

    // Appended to titles of the 2nd and further pages of a listing.
    'page_suffix' => ' — сторінка :page',

    'checkout' => [
        'title' => 'Оформлення замовлення',
        'confirmation' => 'Замовлення № :number',
    ],

    'cart' => [
        'title' => 'Кошик',
    ],

    'search' => [
        'title' => 'Пошук',
        'results' => 'Пошук: :query',
    ],

    'account' => [
        'login' => 'Вхід',
        'register' => 'Реєстрація',
        'forgot_password' => 'Відновлення пароля',
        'reset_password' => 'Новий пароль',
        'verify_email' => 'Підтвердження email',
        'two_factor' => 'Двофакторна автентифікація',
        'confirm_password' => 'Підтвердження пароля',
        'dashboard' => 'Особистий кабінет',
        'profile' => 'Профіль',
        'security' => 'Безпека',
        'appearance' => 'Вигляд',
    ],
];
