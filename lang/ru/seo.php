<?php

// Document titles and meta descriptions, rendered on the server (laravel/head).
// Keep the same keys as lang/uk/seo.php — a test enforces it.

return [
    'home' => [
        'title' => 'Vio — кофе, сыры, сладости и бакалея с доставкой по Украине',
        'description' => 'Кофе, сыры и сливочное масло, шоколад и сладости, оливковое масло, макароны, крупы и консервы: доставка Новой почтой за 1–2 дня, оплата картой или при получении.',
    ],

    'catalog' => [
        'heading' => 'Каталог',
        'title' => 'Каталог — кофе, шоколад, сыры, оливковое масло и другие продукты с доставкой',
        'description' => 'Шоколад и сладости, сыры и масло, оливковое масло, макароны и крупы, консервы, кофе: доставка Новой почтой за 1–2 дня.',
    ],

    'category' => [
        'title' => ':name — купить в Украине, цена от :price',
        'title_without_price' => ':name — купить в Украине',
        'description' => ':name с доставкой по Украине от :price ✓ Новая почта 1–2 дня ✓ Оплата картой или при получении',
    ],

    'product' => [
        'title_coffee' => ':name — купить кофе :weight с доставкой по Украине',
        'title' => ':name — купить с доставкой по Украине',
        'description_coffee' => ':name от :price ✓ Свежая обжарка каждую неделю ✓ Доставка Новой почтой 1–2 дня ✓ Оплата картой или при получении',
        'description' => ':name от :price ✓ Доставка Новой почтой 1–2 дня ✓ Оплата картой или при получении',
    ],

    // Appended to titles of the 2nd and further pages of a listing.
    'page_suffix' => ' — страница :page',

    'checkout' => [
        'title' => 'Оформление заказа',
        'confirmation' => 'Заказ № :number',
    ],

    'cart' => [
        'title' => 'Корзина',
    ],

    'search' => [
        'title' => 'Поиск',
        'results' => 'Поиск: :query',
    ],

    'account' => [
        'login' => 'Вход',
        'register' => 'Регистрация',
        'forgot_password' => 'Восстановление пароля',
        'reset_password' => 'Новый пароль',
        'verify_email' => 'Подтверждение email',
        'two_factor' => 'Двухфакторная аутентификация',
        'confirm_password' => 'Подтверждение пароля',
        'dashboard' => 'Личный кабинет',
        'profile' => 'Профиль',
        'security' => 'Безопасность',
        'appearance' => 'Внешний вид',
    ],
];
