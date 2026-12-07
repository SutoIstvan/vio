<?php

// UI strings of the public storefront, shipped to React (see FrontendTranslations).
// Keep the same keys in lang/ru/storefront.php — a test enforces it.

return [
    'nav' => [
        'catalog' => 'Каталог',
        'about' => 'Про нас',
        'brewing' => 'Як заварювати',
        'account' => 'Особистий кабінет',
    ],

    'header' => [
        'home' => 'Vio — на головну',
        'menu' => 'Меню',
        'search' => 'Пошук',
        'account' => 'Особистий кабінет',
        'cart' => 'Кошик',
    ],

    'cart' => [
        'title' => 'Кошик',
        'items_count' => ':count товар|:count товари|:count товарів',
        'empty' => 'Ваш кошик порожній',
        'continue_shopping' => 'Продовжити покупки',
        'subtotal' => 'Сума',
        'shipping' => 'Доставка',
        'shipping_free' => 'Безкоштовно',
        'total' => 'Разом',
        'checkout' => 'Оформити замовлення',
        'decrease' => 'Зменшити кількість',
        'increase' => 'Збільшити кількість',
        'remove' => 'Видалити з кошика',
    ],

    'language' => [
        'switcher' => 'Мова сайту',
        // Offered to visitors whose browser prefers Russian, so it is
        // asked in Russian; the "stay" answer is in the page language.
        'hint' => [
            'label' => 'Вибір мови',
            'question' => 'Перейти на русскую версию сайта?',
            'switch' => 'Перейти',
            'stay' => 'Залишитися українською',
        ],
    ],

    'breadcrumbs' => [
        'label' => 'Навігаційний ланцюжок',
        'home' => 'Головна',
    ],

    'errors' => [
        'back_home' => 'На головну',
        'to_catalog' => 'До каталогу',
        403 => [
            'title' => 'Доступ заборонено',
            'description' => 'У вас немає доступу до цієї сторінки.',
        ],
        404 => [
            'title' => 'Сторінку не знайдено',
            'description' => 'Можливо, її перенесли або видалили. Перевірте адресу або загляньте до каталогу — там на вас чекає свіжа кава.',
        ],
        419 => [
            'title' => 'Сторінка застаріла',
            'description' => 'Сесія завершилася. Оновіть сторінку та спробуйте ще раз.',
        ],
        429 => [
            'title' => 'Забагато запитів',
            'description' => 'Зачекайте хвилину та спробуйте знову.',
        ],
        500 => [
            'title' => 'Щось пішло не так',
            'description' => 'На сервері сталася помилка. Спробуйте оновити сторінку трохи згодом.',
        ],
        503 => [
            'title' => 'Технічні роботи',
            'description' => 'Ми оновлюємо магазин і скоро повернемося. Дякуємо за терпіння!',
        ],
    ],
];
