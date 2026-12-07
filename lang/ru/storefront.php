<?php

// UI strings of the public storefront, shipped to React (see FrontendTranslations).
// Keep the same keys as lang/uk/storefront.php — a test enforces it.

return [
    'nav' => [
        'catalog' => 'Каталог',
        'about' => 'О нас',
        'brewing' => 'Как заваривать',
        'account' => 'Личный кабинет',
    ],

    'header' => [
        'home' => 'Vio — на главную',
        'menu' => 'Меню',
        'search' => 'Поиск',
        'account' => 'Личный кабинет',
        'cart' => 'Корзина',
    ],

    'cart' => [
        'title' => 'Корзина',
        'items_count' => ':count товар|:count товара|:count товаров',
        'empty' => 'Ваша корзина пуста',
        'continue_shopping' => 'Продолжить покупки',
        'subtotal' => 'Сумма',
        'shipping' => 'Доставка',
        'shipping_free' => 'Бесплатно',
        'total' => 'Итого',
        'checkout' => 'Оформить заказ',
        'decrease' => 'Уменьшить количество',
        'increase' => 'Увеличить количество',
        'remove' => 'Удалить из корзины',
    ],

    'language' => [
        'switcher' => 'Язык сайта',
        // Offered to visitors whose browser prefers Ukrainian, so it is
        // asked in Ukrainian; the "stay" answer is in the page language.
        'hint' => [
            'label' => 'Выбор языка',
            'question' => 'Перейти на українську версію сайту?',
            'switch' => 'Перейти',
            'stay' => 'Остаться на русском',
        ],
    ],

    'breadcrumbs' => [
        'label' => 'Хлебные крошки',
        'home' => 'Главная',
    ],

    'errors' => [
        'back_home' => 'На главную',
        'to_catalog' => 'В каталог',
        403 => [
            'title' => 'Доступ запрещён',
            'description' => 'У вас нет доступа к этой странице.',
        ],
        404 => [
            'title' => 'Страница не найдена',
            'description' => 'Возможно, её перенесли или удалили. Проверьте адрес или загляните в каталог — там вас ждёт свежий кофе.',
        ],
        419 => [
            'title' => 'Страница устарела',
            'description' => 'Сессия истекла. Обновите страницу и попробуйте ещё раз.',
        ],
        429 => [
            'title' => 'Слишком много запросов',
            'description' => 'Подождите минуту и попробуйте снова.',
        ],
        500 => [
            'title' => 'Что-то пошло не так',
            'description' => 'На сервере произошла ошибка. Попробуйте обновить страницу чуть позже.',
        ],
        503 => [
            'title' => 'Технические работы',
            'description' => 'Мы обновляем магазин и скоро вернёмся. Спасибо за терпение!',
        ],
    ],
];
