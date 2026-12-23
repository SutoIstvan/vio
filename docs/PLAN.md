# Vio — интернет-магазин продуктов: кофе, сыры, сладости, бакалея (Украина). Полный план разработки

> Ассортимент: кофе и продукты — шоколад и сладости, сыры и сливочное масло, растительные масла (оливковое), макароны и крупы, консервы (тунец, оливки). **Все товары одинаково важны**: кофе не выделяется ни в тексте, ни в интерфейсе, все категории выглядят одинаково. Всё фасованное, с фиксированным весом/объёмом (без развеса).
> Основной язык — **украинский** (корень сайта), дополнительный — **русский** (`/ru/`).
> Цель всех решений — продажи: SEO на двух языках, быстрая загрузка, минимум трения в корзине и оформлении.
> Домен в примерах — `vio.ua` (заменить на реальный).

---

## 0. Ключевые решения (TL;DR)

| Область                  | Решение                                                                                                                   |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------- |
| Backend                  | Laravel 13 (уже стоит), PHP **8.4** (поднять в `composer.json` с `^8.3` — пакеты Spatie требуют 8.4)                      |
| Frontend                 | Inertia 3 + React 19 + React Compiler + Tailwind 4 (уже стоит)                                                            |
| Рендеринг                | **Inertia SSR обязательно** (уже включён в `config/inertia.php`, нужен прод-процесс)                                      |
| Админка                  | **Filament 5** (`/admin`), украинский интерфейс, MFA для админов                                                          |
| Мультиязычность контента | `spatie/laravel-translatable` (JSON-колонки `{uk, ru}`); в Filament — оба языка во вкладках рядом (`title.uk`/`title.ru`) |
| SEO-теги                 | `laravel/head` (title, description, canonical, OG, JSON-LD) + свой `HreflangTags`; Inertia `serverHead`                   |
| URL-ы                    | Таблица `urls` (переведённые slug-и, история → автоматические 301) + один резолвер                                        |
| Языки в URL              | `uk` — без префикса (`/kava`), `ru` — `/ru/kofe`. **Никаких авто-редиректов**                                             |
| Доставка                 | Нова Пошта API 2.0: отделение, почтомат, курьер; локальный кэш справочников                                               |
| Оплата                   | LiqPay (карта, Apple Pay, Google Pay, Privat24) + **наложенный платёж** НП                                                |
| Поиск                    | Laravel Scout (старт — `database`, рост — Meilisearch), поиск по обоим языкам сразу                                       |
| Кэш/очереди              | Redis + Horizon (сейчас `database` — заменить в проде)                                                                    |
| БД                       | MySQL 8.4 LTS или PostgreSQL 17 (сейчас SQLite — только для локалки)                                                      |
| Шрифты                   | **Заменить DM Sans → Manrope** (у DM Sans и Instrument Sans нет кириллицы!), Playfair Display оставить (кириллица есть)   |
| Хостинг                  | EU (Франкфурт/Варшава) + Cloudflare (PoP в Киеве). Laravel Cloud или Forge+VPS                                            |

---

## 1. Текущее состояние проекта и что нужно поменять

### Что уже есть

- Laravel 13.45, Inertia 3.8, React 19, Tailwind 4, Vite+ (`vp`), Fortify (логин/регистрация/2FA/passkeys), Wayfinder, Pest 5, Larastan, Pint, Boost 2.
- Тема **Boty** перенесена из `theme/` в `resources/js/components/storefront/*`, стили — в `resources/css/app.css` под скоупом `.storefront-theme` (Cream `#F7F4EF`, Sand `#EDE6DC`, Olive `#4F5B3A`, Charcoal `#2C2C2C`, `vio-shadow`, `vio-transition`, анимации `blur-in` и др.).
- Страницы: `storefront/home`, `storefront/shop`, `storefront/product` (данные захардкожены, контент — косметика).

### Обязательные правки фундамента

| #   | Проблема                                                                                          | Что сделать                                                                                                                                                                                                     |
| --- | ------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | **DM Sans / Instrument Sans без кириллицы** → украинский/русский текст рисуется системным шрифтом | В `vite.config.ts` заменить `bunny('DM Sans')` → `bunny('Manrope', …)` (альтернативы: Onest, Inter, Geologica). Убрать Instrument Sans. Playfair Display оставить. Обновить `--font-sans` в `.storefront-theme` |
| 2   | `APP_LOCALE=en`, нет `lang/`                                                                      | `APP_LOCALE=uk`, `APP_FALLBACK_LOCALE=uk`, `APP_FAKER_LOCALE=uk_UA`, `APP_TIMEZONE=Europe/Kyiv`; `php artisan lang:publish` + `laravel-lang/lang` (uk, ru) для сообщений валидации                              |
| 3   | Корзина в `useState` (`cart-context.tsx`) — теряется при перезагрузке, не видна серверу           | Серверная корзина (раздел 7)                                                                                                                                                                                    |
| 4   | Товары захардкожены в `product.tsx` / `shop.tsx`                                                  | Модели + контроллеры + Filament                                                                                                                                                                                 |
| 5   | `StorefrontLayout` — английский meta description для всех страниц                                 | ✅ Сделано (этап 1): head каждой страницы задаётся на сервере через `laravel/head` (раздел 3.6)                                                                                                                 |
| 6   | `title: (title) => \`${title} - ${appName}\``                                                     | ✅ Сделано (этап 1): title-колбэк удалён, title целиком с сервера (`serverHead: true`)                                                                                                                          |
| 7   | `app.blade.php`: фон `oklch(1 0 0)`, скрипт dark-mode                                             | Для витрины фон `#F7F4EF` (без вспышки белого), dark-mode только для кабинета/если нужен                                                                                                                        |
| 8   | Нет SEO-фоллбэка при падении SSR                                                                  | ✅ Не нужен: `@head` выводит теги в HTML и без SSR (раздел 3.6)                                                                                                                                                 |
| 9   | `HandleInertiaRequests` отдаёт весь `user`                                                        | Отдавать только нужные поля; добавить `locale`, `alternates`, `cart`, `store` (телефоны и т.п.)                                                                                                                 |
| 10  | Стартовые `dashboard` / `settings` в стиле админки                                                | Кабинет покупателя переносим в `StorefrontLayout` и стили витрины; админ — только Filament                                                                                                                      |
| 11  | Картинки темы (косметика)                                                                         | Заменить на фото кофе/обжарки (свои фото — важно для E-E-A-T и Google Images)                                                                                                                                   |
| 12  | `composer.json` `php: ^8.3`                                                                       | `^8.4`                                                                                                                                                                                                          |

### Laravel Boost — как использовать

- В корне нет `CLAUDE.md` / `.mcp.json` → выполнить `php artisan boost:install` (выбрать Claude Code) — появятся гайдлайны и MCP-сервер Boost.
- MCP-инструменты Boost в работе: `search-docs` (документация **именно под наши версии**: Laravel 13, Inertia 3, Filament 5, Pest 5, Tailwind 4 — использовать перед каждой новой фичей), `database-schema`, `tinker`, `list-routes`, `last-error`, `read-log-entries`, `browser-logs`.
- После установки Filament и других пакетов — повторно `boost:install`/`boost:update`, чтобы подтянуть их гайдлайны и skills.
- **Свои гайдлайны проекта** в `.ai/guidelines/vio.md` (Boost добавит их в контекст ИИ):
    - каждая строка UI — через `t()`/`__()`, ключи в `lang/{uk,ru}/storefront.php`;
    - `<head>` каждой страницы задаётся на сервере через `laravel/head` (`Head::title()` и т.д.), Inertia `<Head>` не используем;
    - деньги — integer в копейках;
    - новые страницы витрины — только `StorefrontLayout` + токены `.storefront-theme`, компоненты из `components/storefront` и `components/ui`;
    - украинский — основной: сначала поля `uk`, потом `ru`.

---

## 2. Стек и пакеты

### Composer (все проверены на совместимость с Laravel 13)

| Пакет                                                                          | Версия         | Назначение                                    |
| ------------------------------------------------------------------------------ | -------------- | --------------------------------------------- |
| `filament/filament`                                                            | ^5.12          | Админка (Livewire 4 подтянется сам)           |
| `laravel/head`                                                                 | ^0.3           | `<head>`: title, meta, canonical, OG, JSON-LD |
| `lara-zeus/spatie-translatable`                                                | ^2.2           | Установлен, но не используется (см. 14)       |
| `spatie/laravel-translatable`                                                  | ^6.15          | JSON-переводы в моделях                       |
| `filament/spatie-laravel-media-library-plugin` + `spatie/laravel-medialibrary` | ^5.12 / ^11.23 | Фото товаров, конверсии WebP/AVIF, responsive |
| `filament/spatie-laravel-settings-plugin` + `spatie/laravel-settings`          | ^5.12 / ^3.10  | Настройки магазина из админки                 |
| `bezhansalleh/filament-shield` + `spatie/laravel-permission`                   | ^4.3 / ^8.5    | Роли: админ, менеджер, контент, склад         |
| `spatie/laravel-activitylog`                                                   | ^5.1           | Аудит: кто изменил заказ/цену                 |
| ~~`spatie/laravel-sitemap`~~                                                   | —              | Не нужен: свой `Sitemap` на XMLWriter (3.10)  |
| ~~`spatie/schema-org`~~                                                        | —              | Не нужен: JSON-LD строит `laravel/head`       |
| `spatie/laravel-backup`                                                        | ^10.5          | Бэкапы БД + медиа в S3/R2                     |
| `spatie/laravel-honeypot`                                                      | ^4.7           | Антиспам форм без капчи                       |
| `spatie/laravel-data`                                                          | ^4.23          | DTO для пропсов Inertia + генерация TS-типов  |
| `propaganistas/laravel-phone`                                                  | ^6.1           | Валидация/нормализация `+380…`                |
| `laravel/scout`                                                                | ^11.11         | Поиск                                         |
| `laravel/horizon`                                                              | latest         | Мониторинг очередей (Redis)                   |
| `laravel/octane` (опционально)                                                 | ^2.26          | FrankenPHP, TTFB < 100 мс                     |
| `laravel/nightwatch` или Sentry                                                | —              | Мониторинг ошибок и производительности        |

**Нова Пошта и LiqPay — пишем свои тонкие клиенты** на `Http::` (полный контроль, ретраи, логирование, `Http::fake()` в тестах). Готовые пакеты (`daaner/novaposhta`, liqpay SDK) — старые и без тестируемости.

### NPM

- Уже есть: React 19, Radix, shadcn/ui, lucide, sonner, vaul.
- Добавить: `embla-carousel-react` (галерея/слайдеры, ~7 KB), `react-imask` или лёгкая своя маска телефона. Без тяжёлых библиотек (никаких moment/lodash целиком).

---

## 3. Мультиязычность и SEO-архитектура (ядро проекта)

### 3.1 Юридическая рамка (важно!)

Закон Украины «Про забезпечення функціонування української мови як державної», ст. 27:

- сайт компании, зарегистрированной в Украине, **по умолчанию должен открываться на украинском**;
- другие языковые версии разрешены, **но украинская должна быть не меньше по объёму и содержанию**.

Следствия для архитектуры:

- корень `/` = украинский, `x-default` → украинская версия;
- русская версия не может содержать больше контента, чем украинская (нет «RU-only» SEO-текстов и статей);
- в админке украинские поля обязательны, русские — обязательны для публикации RU-версии страницы;
- в переключателе языка — **текст «UA / RU», никаких флагов** (флаг РФ на украинском сайте — репутационная катастрофа).

### 3.2 Поисковый контекст

- Яндекс в Украине заблокирован → весь органический трафик даёт **Google** (~95%+).
- Около половины запросов — на русском: «кофе в зернах купить», «свежеобжаренный кофе», «кофе для турки». Украинские: «кава в зернах купити», «свіжообсмажена кава», «кава для турки».
- **Семантическое ядро собираем отдельно для каждого языка** (Google Keyword Planner с регионом «Украина», Serpstat — украинский сервис с хорошей базой по UA, Google Search Console). Русские тексты — **не дословный перевод**, а оптимизация под русские запросы.
- Учитываем смешанные запросы: суржик, транслит («kava v zernah»), неправильную раскладку — это решается в поиске по сайту (раздел 12).

### 3.3 Схема URL

| Сущность               | Украинский (по умолчанию)                   | Русский                             | Индексация          |
| ---------------------- | ------------------------------------------- | ----------------------------------- | ------------------- |
| Главная                | `/`                                         | `/ru`                               | index               |
| Категория              | `/kava`                                     | `/ru/kofe`                          | index               |
| Подкатегория           | `/kava/kava-v-zernakh`                      | `/ru/kofe/kofe-v-zernah`            | index               |
| SEO-посадочная фильтра | `/kava/kava-v-zernakh/efiopiia`             | `/ru/kofe/kofe-v-zernah/efiopiya`   | index               |
| Товар                  | `/efiopiia-irhacheffe`                      | `/ru/efiopiya-irgacheffe`           | index               |
| Страница CMS           | `/dostavka-i-oplata`                        | `/ru/dostavka-i-oplata`             | index               |
| Блог                   | `/blog`, `/blog/yak-zavaryty-kavu-v-turtsi` | `/ru/blog/kak-zavarit-kofe-v-turke` | index               |
| Корзина                | `/cart`                                     | `/ru/cart`                          | **noindex**         |
| Оформление             | `/checkout`                                 | `/ru/checkout`                      | **noindex**         |
| Кабинет                | `/account/*`                                | `/ru/account/*`                     | **noindex**         |
| Поиск                  | `/search?q=`                                | `/ru/search?q=`                     | **noindex, follow** |
| Отслеживание заказа    | `/track`                                    | `/ru/track`                         | noindex             |

Правила:

- Slug-и: украинский — `Str::slug($name, '-', 'uk')` (транслит близкий к КМУ-2010: г→h, х→kh, я→ia), русский — `Str::slug($name, '-', 'ru')`; ручная правка в админке.
- Системные страницы (`cart`, `checkout`, `account`, `search`) — одинаковый английский slug для обоих языков: они noindex, переводить их slug бессмысленно, а маршрутизация проще.
- Канонический формат: **https, без www, без завершающего слэша, нижний регистр**. Всё остальное → 301 (middleware `NormalizeUrl`).
- Товары — **плоские URL** без категории: при переносе товара между категориями URL не меняется.

### 3.4 Таблица `urls` и резолвер

```
urls
- id
- urlable_type, urlable_id     (Category | Product | Page | Post | FilterLanding)
- locale                       ('uk' | 'ru')
- path                         ('kava-v-zernakh/monosorty')
- is_primary (bool)            (false = старый адрес → 301 на primary)
- timestamps
UNIQUE (locale, path)
INDEX  (urlable_type, urlable_id, locale, is_primary)
```

- При смене slug-а/родителя: создаётся новая primary-строка, старые → `is_primary=false` → резолвер отдаёт **301 сразу на актуальный адрес** (без цепочек).
- Альтернативные языковые версии сущности = её primary-строки для каждой локали → из них строятся `hreflang` и переключатель языка.
- Резолв — один запрос по уникальному индексу `(locale, path)`; кэш добавим, только если профилирование покажет нужду.
- Модели с адресами используют трейт `App\Models\Concerns\HasUrls` (`urlPathFor()`, `isPublishedIn()`, `localizedUrls()`); строки `urls` синхронизируются на `saved`. Старый non-primary адрес другой сущности можно занять — он удаляется.

**Маршруты** (сделано на этапе 1):

```php
// routes/storefront.php — системные страницы витрины (одинаковый английский slug в обоих языках)
Route::get('/', HomeController::class)->name('home');
Route::get('cart', …)->name('cart');            // этап 3
// …

// routes/web.php
Route::prefix('ru')->name('ru.')->group(__DIR__.'/storefront.php');   // ru.home, ru.cart, …
Route::group([], __DIR__.'/storefront.php');                         // home, cart, … (украинский)
Route::fallback(ResolveUrlController::class);                       // страницы, категории, товары
```

- Украинские имена маршрутов **без префикса** (`home`, а не `uk.home`): так продолжают работать `route('home')`, Fortify и стартовый код.
- Вместо catch-all `{path}` — `Route::fallback`: он матчится после всех маршрутов, поэтому не может перехватить `admin`, `livewire`, `storage`, `up`, `sitemap.xml`, `robots.txt` — исключения не нужны.
- Middleware `SetLocale` (глобально в группе `web`) определяет язык по первому сегменту пути.
- `ResolveUrlController`: ищет `(locale, path)` → 301 при `is_primary=false` или заглавных буквах → иначе делегирует в `PageController@show` (далее `CategoryController` / `ProductController`) → не найдено: таблица `redirects` → иначе 404 (+ запись в `not_found_logs` через `defer()`).
- На фронте — `useLocalizedRoute()`: `localized(shop())` → `/shop` или `/ru/shop`. URL сущностей (товары, категории) **всегда приходят готовыми с бэкенда**.

### 3.5 Мета-теги каждой индексируемой страницы

```html
<html lang="uk">
    <!-- или "ru" -->
    <title>Кава в зернах — купити свіжообсмажену каву | Vio</title>
    <meta name="description" content="…" />
    <link rel="canonical" href="https://vio.ua/kava-v-zernakh" />
    <!-- ВСЕГДА self, на своём языке -->
    <link
        rel="alternate"
        hreflang="uk-UA"
        href="https://vio.ua/kava-v-zernakh"
    />
    <link
        rel="alternate"
        hreflang="ru-UA"
        href="https://vio.ua/ru/kofe-v-zernah"
    />
    <link
        rel="alternate"
        hreflang="x-default"
        href="https://vio.ua/kava-v-zernakh"
    />
    <meta name="robots" content="index, follow, max-image-preview:large" />
    <meta property="og:type|og:title|og:description|og:url|og:image" … />
    <meta property="og:locale" content="uk_UA" />
    <meta property="og:locale:alternate" content="ru_UA" />
```

Типичные ошибки, которых избегаем:

- canonical с RU-страницы на UA-страницу (убивает русскую версию в индексе) — **canonical всегда на себя**;
- hreflang на noindex-страницах или на страницах, чьей пары нет (если RU-перевод не опубликован — hreflang `ru-UA` не выводим);
- hreflang без обратной ссылки (обе версии обязаны ссылаться друг на друга и на себя).

`ru-UA` (а не просто `ru`) — сигнал Google, что русская версия для русскоязычных пользователей **в Украине**.

### 3.6 Реализация SEO на бэкенде и фронте

Сделано на этапе 1 на пакете `laravel/head` вместо своего `SeoManager`:

- Контроллер задаёт head на сервере: `Head::title($name)->description(…)->schema(Schema::breadcrumbs()->items([…]))`. Суффикс « | Vio», canonical (self, без query), `robots` по умолчанию, OG и Twitter — из `Head::defaults()` в `AppServiceProvider`; OG/Twitter title/description/url берутся из title/description/canonical автоматически.
- `@head` в `app.blade.php` выводит теги **в исходном HTML всегда** — с SSR и без (фоллбэк больше не нужен); Inertia `serverHead: true` синхронизирует их при клиентских переходах через prop `head`. React-компонент `<Head>` не используем.
- `Head::defaults()` вычисляется один раз при загрузке, до определения языка, поэтому `og:locale`, `og:locale:alternate` и hreflang выводит свой TagBuilder `App\Support\Seo\HreflangTags` в момент рендера — из `App\Support\Seo\AlternateUrls` (для именованных маршрутов обоих языков — автоматически, для сущностей из `urls` — `AlternateUrls::set($model->localizedUrls())`). На страницах с `noindex` hreflang не выводится.
- `noindex` — route-middleware `noindex` (кабинет, Fortify-страницы; дальше — корзина, checkout, поиск). Ошибки (404 и др.) — `noindex, follow` через `Head::errors()`.
- Ошибки рендерятся страницей `storefront/error` в стиле витрины и на языке URL (`Inertia::handleExceptionsUsing` в `bootstrap/app.php`); 404 — всегда, остальные — когда выключен debug.
- JSON-LD (`<script type="application/ld+json">`) — в `<head>`, экранирование делает `laravel/head`.

### 3.7 Шаблоны мета-тегов (редактируются в админке, перекрываются вручную)

| Тип               | UA                                                                                                                 | RU                                                                                                                     |
| ----------------- | ------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------- |
| Товар title       | `{name} — купити каву {weight} \| Vio`                                                                             | `{name} — купить кофе {weight} с доставкой по Украине \| Vio`                                                          |
| Товар description | `{name} від {price} ₴ ✓ Свіжа обсмажка щотижня ✓ Доставка Новою поштою 1–2 дні ✓ Оплата карткою або при отриманні` | `{name} от {price} ₴ ✓ Свежая обжарка каждую неделю ✓ Доставка Новой почтой 1–2 дня ✓ Оплата картой или при получении` |
| Категория title   | `{name} — купити в Україні, ціна від {min_price} ₴ \| Vio`                                                         | `{name} — купить в Украине, цена от {min_price} ₴ \| Vio`                                                              |
| Пагинация         | + ` — сторінка {n}`                                                                                                | + ` — страница {n}`                                                                                                    |

- Title ≤ 60 символов (≈580 px), description ≤ 160; в админке — счётчики и превью сниппета Google.
- H1 отдельно от title (редактируемый). Один H1 на страницу.
- `alt` у картинок — на каждом языке (custom properties медиа `alt.uk`, `alt.ru`), имена файлов — slug товара.

### 3.8 Фильтры (faceted navigation) — без мусора в индексе

- **SEO-посадочные** (`FilterLanding`): категория + значение атрибута (страна, обработка, метод заваривания), например «Кава в зернах з Ефіопії» / «Кофе в зернах из Эфиопии». Своя таблица: собственные slug-и, H1, title, description, SEO-текст на обоих языках. Индексируются, есть в sitemap, на них ссылаются фильтры (ссылкой `<a href>`, а не только JS).
- Любые другие комбинации — `?country=ethiopia,kenya&process=natural`: `noindex, follow` + canonical на категорию.
- Сортировка `?sort=` — `noindex`, canonical на версию без сортировки.
- Пагинация `?page=2` — **index, follow, self-canonical**, SEO-текст и FAQ только на 1-й странице, суффикс в title. Ссылки пагинации — настоящие `<a href>`; кнопка «Показати ще» поверх них.

### 3.9 Структурированные данные (JSON-LD)

| Страница  | Типы                                                                                                                                                                                                                   |
| --------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Все       | `Organization` (логотип, контакты, соцсети), `WebSite`                                                                                                                                                                 |
| Товар     | `Product` + `Offer` / `AggregateOffer` (цена в `UAH`, `availability`, `priceValidUntil`, `shippingDetails` → `OfferShippingDetails` для UA, `hasMerchantReturnPolicy`), `AggregateRating` + `Review`, `BreadcrumbList` |
| Категория | `CollectionPage` + `ItemList`, `BreadcrumbList`                                                                                                                                                                        |
| Статья    | `Article`/`BlogPosting` (автор, дата, картинка), `BreadcrumbList`                                                                                                                                                      |
| Контакты  | `LocalBusiness`/`CafeOrCoffeeShop` (если есть точка самовывоза/кофейня)                                                                                                                                                |
| FAQ       | `FAQPage` (rich-результатов Google для магазинов почти не даёт, но не вредит)                                                                                                                                          |

Проверка: Rich Results Test + отчёты «Улучшения» в Search Console.

### 3.10 Sitemap и robots.txt

- `/sitemap.xml` (index) → `/sitemaps/{pages,categories,landings,products,blog}.xml`.
- В каждом `<url>` — `<xhtml:link rel="alternate" hreflang="uk-UA|ru-UA|x-default">` и `<image:image>` для товаров.
- `<lastmod>` = реальный `updated_at`. Только indexable + опубликованные + primary URL.
- Генерация (сделано на этапе 1): `App\Support\Seo\Sitemap` строит XML на лету и кэширует его; кэш сбрасывается при любом изменении сущности с адресами (`HasUrls`). Разделы добавляются в `Sitemap::SECTIONS` (сейчас `pages`: главные обоих языков + CMS-страницы).
- `robots.txt` — маршрут `RobotsController` (статический `public/robots.txt` удалён): в production — правила ниже, на любом другом окружении — `Disallow: /`.
- `robots.txt`:
    ```
    User-agent: *
    Disallow: /admin
    Disallow: /cart
    Disallow: /ru/cart
    Disallow: /checkout
    Disallow: /ru/checkout
    Disallow: /account
    Disallow: /ru/account
    Disallow: /api/
    Sitemap: https://vio.ua/sitemap.xml
    ```
    Фильтры **не закрывать** в robots (иначе Google не увидит `noindex`) — для небольшого каталога краулинговый бюджет не проблема.
- Staging: `Disallow: /` + заголовок `X-Robots-Tag: noindex` + basic auth.

### 3.11 Переключатель и подсказка языка

- Переключатель `UA | RU` в шапке и футере ведёт на `alternates[locale]` **той же страницы** (если пары нет — на родительскую категорию/главную другого языка).
- **Плашка-подсказка** (без авто-редиректа): рендерится **только на клиенте после гидрации** (SSR-HTML одинаков для всех → нет клоакинга, нет hydration mismatch). Условие: страница `uk`, `navigator.languages[0]` начинается с `ru`, нет cookie `lang_hint_dismissed`. Текст: «Перейти на русскую версию? / Залишитися українською». Выбор сохраняется в cookie на год.
- Опционально (не по умолчанию): редирект по **явному прошлому выбору** пользователя (cookie `preferred_locale`). Googlebot cookie не хранит, поэтому SEO это не вредит; по IP и `Accept-Language` — **никогда**.

### 3.12 Технический SEO-чеклист

- [ ] 301: http→https, www→без www, `/path/`→`/path`, `/Path`→`/path`, `/index.php`→`/`
- [ ] Ресурс `Redirects` в админке (импорт CSV при миграции со старого сайта), счётчик срабатываний
- [ ] Лог 404 (`not_found_logs`) с кнопкой «Создать редирект»
- [ ] Товар снят с продажи → страница остаётся (200, «Немає в наявності» + аналоги и подписка «Повідомити про наявність»); удалён навсегда → 301 на категорию
- [ ] Хлебные крошки на всех страницах каталога (UI + `BreadcrumbList`)
- [ ] Перелинковка: SEO-тексты категорий → посадочные и товары; блог → товары; товар → категория, «з цим купують»; футер → главные категории
- [ ] Search Console: domain-property, отправить sitemap, мониторить обе версии (`/` и `/ru/`)
- [ ] Google Business Profile, если есть точка самовывоза/кофейня
- [ ] E-E-A-T: страница «Про нас» с историей обжарщика, фото цеха, сертификаты Q-грейдера, авторы статей блога

### 3.13 Контент для SEO

- SEO-тексты категорий (под фильтрами/товарами, 1500–3000 знаков, с подзаголовками и FAQ), на обоих языках.
- **Контент-хаб «Як заварювати каву»**: турка, V60, кемекс, аеропрес, френч-прес, гейзер, еспресо — информационные запросы с большим объёмом («как заварить кофе в турке»), из статей — блоки товаров «Рекомендуемый кофе для турки».
- Гайды: «арабіка vs робуста», «обробка: мита / натуральна / хані», «ступінь обсмаження», «як зберігати каву».
- Переводы: черновик через AI-переводчик (DeepL/LLM) + **обязательная вычитка носителем** и адаптация под русскую семантику.

---

## 4. Модель данных

### Каталог

```
categories           id, parent_id, position, is_active, show_in_menu, image,
                     name{uk,ru}, h1{uk,ru}, description{uk,ru}, seo_text{uk,ru},
                     meta_title{uk,ru}, meta_description{uk,ru}, timestamps
products             id, type (coffee|drip|capsule|tea|accessory|bundle|grocery), unit (g|ml),
                     is_active, is_featured, published_at, position, primary_category_id,
                     name{uk,ru}, short_description{uk,ru}, description{uk,ru}, h1{uk,ru},
                     meta_title{uk,ru}, meta_description{uk,ru},
                     -- кофейный профиль:
                     origin_country_id, region{uk,ru}, farm, altitude_min, altitude_max,
                     variety{uk,ru}, processing_id, roast_level (enum), sca_score (decimal),
                     acidity, body, sweetness, bitterness (tinyint 1–5),
                     -- информация о пищевом продукте (все типы, кроме аксессуаров):
                     ingredients{uk,ru}, allergens{uk,ru}, nutrition (json на 100 г/мл: кДж, ккал,
                     жиры, насыщенные, углеводы, сахара, белки, соль), storage_conditions{uk,ru},
                     shelf_life{uk,ru}, manufacturer{uk,ru} (производитель/импортёр с адресом),
                     rating_avg, reviews_count (денормализация), timestamps, soft deletes
product_variants     id, product_id, sku (unique), barcode (EAN → gtin в JSON-LD),
                     net_quantity (в unit товара: 250 г, 500 мл, 1000 г…),
                     price (int, копейки), compare_at_price, cost_price,
                     stock_qty (может быть < 0 = должны покупателям), track_stock (новые — вкл.),
                     availability (in_stock|roast_to_order|on_order|out_of_stock),
                     shipping_weight_grams, is_default, is_active, position
grind_options        id, name{uk,ru}, position          (зерно / еспресо / турка / фільтр / френч-прес / гейзер)
product_grind_option product_id, grind_option_id        (какие помолы доступны товару)
category_product     category_id, product_id, position
attributes           id, code, type (select|multiselect), is_filterable, is_landing_allowed, name{uk,ru}, position
attribute_values     id, attribute_id, slug{uk,ru}, value{uk,ru}, color (для нот вкуса), position
product_attribute_value  product_id, attribute_value_id   (страна, обработка, методы заваривания, ноты вкуса, бренд, …)
filter_landings      id, category_id, attribute_value_ids (json), h1/title/description/seo_text {uk,ru}, is_active
product_relations    product_id, related_id, type (related|cross_sell|upsell)
media                (spatie) — фото товаров/категорий/статей; alt{uk,ru} в custom_properties
reviews              id, product_id, user_id?, order_id?, author_name, rating, body, locale,
                     is_verified_purchase, is_approved, reply (ответ магазина), photos (media), timestamps
stock_notifications  id, product_variant_id, email|phone, locale, notified_at
```

> Помол — **не вариант**, а опция позиции заказа: склад один и тот же, цена одна. Вариант = фасовка (вес или объём).
> Продукты — один тип `grocery`; шоколад, сыры, масла и т. д. различаются **категориями** и характеристиками (бренд, страна, свои атрибуты), а не типами. Тип управляет только формой и блоками страницы: профиль кофе и помол — для кофе, «Склад і харчова цінність» — для всего съедобного, «обжарим под заказ» — только кофе.

### SEO

```
urls                 (см. 3.4)
redirects            id, from_path, to_path, status_code (301|302), hits, last_hit_at
not_found_logs       id, path, referer, hits, last_seen_at
seo_templates        (в settings) шаблоны title/description по типу сущности и языку
```

### Корзина и заказы

```
carts                id, token (uuid, cookie), user_id?, locale, promo_code_id?,
                     contact_phone?, contact_email? (для брошенных корзин), reminded_at, timestamps
cart_items           id, cart_id, product_variant_id, grind_option_id?, quantity
orders               id, number (публичный, с 10001), uuid (для URL), user_id?, locale,
                     status, payment_status, payment_method (liqpay|cod), delivery_method (np_warehouse|np_postomat|np_courier),
                     first_name, last_name, middle_name?, phone (E.164), email?, comment, do_not_call,
                     subtotal, discount_total, shipping_total, total, currency ('UAH'),
                     promo_code_id?, promo_code (snapshot),
                     np_city_ref, np_city_name, np_warehouse_ref, np_warehouse_name,
                     np_street_ref?, np_street_name?, np_house?, np_flat?,
                     ttn, ttn_ref, np_status_code, np_status_text, np_status_updated_at,
                     utm_source, utm_medium, utm_campaign, gclid, fbclid, referrer, ip, user_agent,
                     analytics_sent_at, paid_at, shipped_at, delivered_at, cancelled_at, timestamps
order_items          id, order_id, product_variant_id?, product_name{uk,ru} (snapshot), sku,
                     size_label (snapshot: «250 г», «1 л»), grind_name (snapshot), unit_price, quantity, total
order_status_history id, order_id, from_status, to_status, comment, user_id?, created_at
order_notes          id, order_id, user_id, body, is_internal, created_at
payments             id, order_id, provider ('liqpay'), provider_order_id (VIO-10234-1), provider_payment_id,
                     status, amount, paytype, raw_payload (json), created_at
promo_codes          id, code (unique, uppercase), type (percent|fixed|free_shipping), value, min_subtotal,
                     starts_at, ends_at, usage_limit, per_customer_limit, used_count,
                     applies_to (all|categories|products), is_active
promo_code_usages    promo_code_id, order_id, phone, user_id?
```

### Клиенты и прочее

```
users                + phone, first_name, last_name, locale, is_admin, marketing_consent,
                       refusals_count, is_blacklisted, require_prepayment
addresses            id, user_id, np_city_ref/name, np_warehouse_ref/name, delivery_method, is_default
wishlists            user_id, product_id
subscribers          id, email, locale, confirmed_at, source
np_cities            ref (pk), name_uk, name_ru, area_uk, area_ru, settlement_type, updated_at
np_warehouses        ref (pk), city_ref, number, type (branch|postomat|cargo), name_uk, name_ru,
                     short_address_uk, short_address_ru, max_weight, lat, lng, schedule (json), is_active
pages                id, template, is_active, title{uk,ru}, blocks{uk,ru} (Filament Builder JSON), meta …
posts / post_categories   блог (title, excerpt, body, cover, author_id, published_at, meta {uk,ru})
menus / menu_items   шапка, футер (дерево, ссылка на сущность или URL)
banners              hero/промо-баннеры с датами показа, по языкам
faqs                 вопрос/ответ {uk,ru}, привязка к категории/странице
settings             (spatie) general, shipping, payments, seo, notifications, analytics, legal
activity_log         (spatie)
```

Индексы: все FK, `orders(status, created_at)`, `orders(phone)`, `orders(ttn)`, `product_variants(sku)`, `np_warehouses(city_ref, type)`, полнотекстовые/поисковые по `np_cities.name_uk/name_ru`.

### Enum-ы (`app/Enums`)

`Locale`, `OrderStatus`, `PaymentStatus`, `PaymentMethod`, `DeliveryMethod`, `RoastLevel`, `Availability`, `ProductType`, `NpTrackingStatus` — с методами `label()` (через `__()`) и `color()` для Filament.

---

## 5. Каталог: страницы и компоненты

### 5.1 Структура каталога (стартовая)

Один каталог (`/shop`) — общий вход. Все виды товаров равноправны и стоят на верхнем уровне рядом; кофе — одна из категорий, его формы — подкатегории.

- **Кава / Кофе** → Кава в зернах (→ Моносорти, Бленди, Еспресо, Фільтр, Без кофеїну), Мелена кава, Дріп-кава, Кава в капсулах (сумісні з Nespresso)
- **Сири та вершкове масло** (фасовані; швидкопсувні — див. раздел 9)
- **Шоколад і солодощі**
- **Олія** → Оливкова олія (продаётся в мл: 500 мл / 1 л, цена за 100 мл)
- **Макарони та крупи**
- **Консерви** → Тунець, Оливки та маслини
- **Чай**
- **Аксесуари** (V60, фільтри, кавомолки, турки)
- **Подарункові набори**
- **Опт / HoReCa** — отдельная лендинг-страница с формой заявки (B2B — крупные чеки)

### 5.2 Страница категории

- Хлебные крошки → H1 → короткий интро-текст (1–2 строки) → чипсы подкатегорий (только mobile).
- Первая группа фильтров на каждой странице каталога — **«Категорії»**: все категории верхнего уровня рядом, с числом товаров, плюс «Усі товари»; ветка текущей категории раскрыта до неё. Каждый пункт — ссылка на индексируемую страницу категории, а не query-параметр. На mobile этот блок в шторке фильтров.
- Весь каталог (`/shop`) не выделяет ни одну категорию: порядок «Популярні» чередует категории (первый товар каждой, затем второй…), а из характеристик показываются только те, что есть у большинства категорий (страна, бренд). Обсмаження, ноти смаку, спосіб заварювання появляются внутри категории.
- Фильтры одинаковые для всех категорий: сайдбар показывается всегда; в каждой категории — бренд, цена (поля «від / до» в гривнах, `price_from` / `price_to`), «в наличии», плюс атрибуты товаров категории (страна, обработка, обсмаження, метод заваривания, ноты вкуса, вес). Группа показывается даже с одним значением. Desktop — сайдбар, mobile — `Sheet` снизу с кнопкой «Показати N товарів».
- Активные фильтры чипсами с крестиком, «Скинути все».
- Сортировка: популярні, нові, дешевші, дорожчі, рейтинг.
- Сетка карточек (2 колонки mobile, 3–4 desktop), пагинация `<a href>` + «Показати ще» (Inertia infinite scroll/merge props).
- Внизу: SEO-текст (свёрнут до 4–5 строк, но **в HTML полностью**), FAQ-аккордеон, перелинковка на посадочные.

**Карточка товара**: фото (aspect-ratio фиксирован, без CLS), бейджи («Хіт», «Новинка», «-15%», SCA 86+), название, ноты вкуса (2–3 чипса), шкала обсмаження, цена «від 420 ₴» + перечёркнутая, кнопка «В кошик» (дефолтный вариант) или быстрый выбор веса, сердечко «в избранное».

### 5.3 Страница товара

- Галерея: главное фото — `fetchpriority="high"` (LCP), миниатюры, свайп на mobile, zoom (lazy-компонент).
- Название (H1), рейтинг + число отзывов (якорь к отзывам), SKU.
- **Выбор веса**: 250 г / 500 г / 1 кг — цена, «≈ 168 ₴ за 100 г», выгода «-10%» у крупных.
- **Выбор помола**: В зернах / Під еспресо / Під турку / Під фільтр / Під френч-прес / Під гейзер + подсказка «мелена кава швидше втрачає аромат».
- Количество, **«Додати в кошик»**. «Купити в 1 клік» — позже (после запуска).
- Наличие: «В наявності» / «Обсмажимо під замовлення — відправка {дата}».
- **Блок доставки**: «Замовте до 15:00 — відправимо сьогодні», «Нова пошта 1–2 дні, доставка за тарифами перевізника», «Мінімальна сума замовлення — 1000 ₴», «Оплата карткою онлайн».
- **Профиль вкуса**: шкалы кислотність / тіло / солодкість / гіркота (1–5), ноты вкуса с цветами, SCA-оценка.
- **Факты происхождения** (таблица): бренд, країна, регіон, ферма, висота, сорт, обробка, обсмаження.
- **Склад і харчова цінність** (все съедобные товары, если заполнено): склад, алергени, таблица харчової цінності на 100 г/мл, умови зберігання, термін придатності, виробник/імпортер — обязательная информация до покупки (раздел 18).
- Методы заваривания — иконки + ссылки на гайды блога.
- Описание (rich-text), отзывы (с фото, «Перевірена покупка», ответ магазина), форма отзыва.
- «З цим купують» (кросс-сейл: дрипы, фильтры), «Схожі», «Ви переглядали» (localStorage).
- **Sticky-панель покупки на mobile** (цена + кнопка) при скролле ниже кнопки.
- Тяжёлые блоки (отзывы, похожие) — Inertia **deferred props** / `WhenVisible`.

### 5.4 Главная

Announcement bar («Мінімальне замовлення — 1000 ₴, доставка Новою поштою за 1–2 дні») → Hero (адаптировать текущий `hero.tsx`; текст про весь ассортимент, не про одну категорию) → «Хіти продажів» (товары из разных категорий) → категории плитками (все одинаковые) → trust badges (адаптировать `trust-badges.tsx`) → отзывы (`testimonials.tsx`) → блог-тизер → подписка (`newsletter.tsx`) → SEO-текст. Главная **полностью управляется из админки** (секции, порядок, баннеры).

---

## 6. Дизайн-система и компоненты фронтенда

### 6.1 Стили

- Все новые страницы (корзина, checkout, кабинет, блог, CMS-страницы, 404) — **в стилях витрины**: `StorefrontLayout` → `.storefront-theme`, токены `bg-background`, `bg-card`, `text-primary`, `rounded-2xl`, `vio-shadow`, `vio-transition`, `font-serif` (Playfair) для заголовков, `font-sans` (Manrope) для текста.
- Auth-страницы Fortify (вход, регистрация, сброс пароля) — перерисовать в стиле витрины.
- Цвета статусов (успех/ошибка/предупреждение) добавить в `.storefront-theme` в той же тёплой гамме.
- Доступность: контраст Olive на Cream ≈ 7:1 (ок), фокус-кольца, `aria-live` для корзины, клавиатурная навигация (Radix).

### 6.2 Структура файлов

```
resources/js/
  pages/storefront/
    home.tsx  category.tsx  product.tsx  search.tsx  page.tsx  track.tsx
    cart.tsx  checkout/index.tsx  checkout/success.tsx  checkout/failed.tsx
    blog/index.tsx  blog/show.tsx
    account/{index,orders,order,addresses,wishlist,profile,security}.tsx
    errors/{404,500,503}.tsx
  components/storefront/
    layout/   header, mega-menu, mobile-menu, footer, announcement-bar,
              language-switcher, language-suggestion, cookie-consent, search-autocomplete
    seo/      seo-head, json-ld, breadcrumbs
    catalog/  product-card, product-grid, filters-panel, filters-sheet, active-filters,
              sort-select, pagination, load-more, category-header, seo-text, faq
    product/  gallery, variant-selector, grind-selector, quantity-input, add-to-cart,
              buy-one-click-dialog, taste-profile, flavor-notes, origin-facts, brew-methods,
              delivery-estimate, stock-badge, price, reviews, review-form, related-products,
              sticky-buy-bar, notify-when-available
    cart/     cart-drawer, cart-line, cart-summary, free-shipping-progress, promo-code, cart-upsell
    checkout/ contact-section, delivery-section, np-city-combobox, np-warehouse-combobox,
              np-courier-address, payment-section, order-summary, place-order-button
    account/  account-nav, order-card, order-timeline, address-card
    content/  blocks/* (рендер блоков Filament Builder), rich-text, blog-card
  hooks/      use-locale, use-trans, use-localized-route, use-cart, use-debounce, use-recently-viewed
  lib/        money.ts (формат «1 250 ₴»), phone.ts, analytics.ts (dataLayer), i18n.ts, plural.ts
  types/      generated.d.ts (из spatie/laravel-data → typescript-transformer)
```

### 6.3 Переводы интерфейса

- Строки UI витрины — `lang/{uk,ru}/storefront.php` (ключи вида `storefront.cart.title`, единый источник для Laravel и React; паритет ключей проверяет тест). `lang/{uk,ru}.json` и `lang/{uk,ru}/validation.php` и т.п. управляются laravel-lang — свои строки туда не кладём.
- На фронт уходят только группы из `FrontendTranslations::GROUPS`, через **Inertia once-prop** `translations` с ключом `translations.{locale}`: словарь есть в SSR-HTML первой страницы, при переходах внутри сайта не передаётся повторно, при смене языка приходит новый.
- Фронт: `useTrans()` → `t(key, replace)` / `tc(key, count)` — порт `__()`/`trans_choice()` Laravel (плейсхолдеры `:name`/`:Name`/`:NAME`, условия `{0}`/`[2,*]`).
- Множественные формы: украинский/русский — 3 формы (1 товар / 2 товари / 5 товарів), правило выбора то же, что в Laravel `MessageSelector`.
- Деньги: целые копейки → формат `1 250 ₴` (узкий неразрывный пробел), без копеек, если 0.
- Телефон: отображение `+38 (067) 123-45-67`, хранение E.164 `+380671234567`.
- Даты: `Intl.DateTimeFormat('uk-UA' | 'ru-UA')`, часовой пояс Europe/Kyiv.

---

## 7. Корзина

### Архитектура

- **Серверная корзина**: таблицы `carts`/`cart_items`, httpOnly cookie `cart_token` (uuid, 90 дней). При логине — слияние гостевой корзины с корзиной пользователя.
- Сервис `CartService` (add/update/remove/applyPromo/merge) + `CartPricing` — **единый расчёт** (subtotal → скидки → доставка → total) для корзины, checkout и заказа. Цены и наличие всегда пересчитываются на сервере, клиенту не доверяем.
- Shared prop `cart` — лёгкая сводка (`count`, `subtotal`) на каждом запросе (кэш в Redis по токену). Полный состав для drawer — partial reload `only: ['cartDetails']` при открытии.
- Мутации — Inertia `router.post/patch/delete` с `preserveScroll` + **оптимистичное обновление** UI (в Inertia 3 есть встроенная поддержка — сверить API через Boost `search-docs`), откат при ошибке + toast.

### UX

- Drawer (адаптировать `cart-drawer.tsx`) открывается при добавлении + страница `/cart`.
- Позиция: фото, название, вес, помол (можно поменять), цена, количество (−/+), удалить (с «Скасувати» в toast).
- **Прогресс-бар минимальной суммы заказа** (1000 ₴, в настройках): «До мінімальної суми замовлення залишилось 230 ₴»; кнопка «Оформити» неактивна, пока сумма меньше (проверка и на сервере в `PlaceOrderAction`). Доставка **платная** (за тарифами НП, платит получатель) — бесплатной доставки нет.
- Апселл в корзине: дрипы, фильтры, шоколад к кофе; при сумме ниже минимума — подборка недорогих товаров «додайте до замовлення».
- Промокод (свёрнутое поле), понятные ошибки («мінімальна сума 500 ₴», «термін дії минув»).
- Если цена/наличие изменились с момента добавления — плашка в корзине.
- Пустая корзина — хиты продаж + ссылка в каталог.
- Брошенные корзины: если на checkout введён телефон/email, но заказ не создан → напоминание через 1 ч и 24 ч (этап 2).
- Очистка старых гостевых корзин — `model:prune`.

---

## 8. Оформление заказа (Checkout)

### Принципы

- **Одна страница**, гостевой заказ без регистрации (регистрация — галочкой «Створити акаунт» или после заказа).
- Минимум полей, автозаполнение для залогиненных, сохранённые отделения НП.
- Справа (desktop) — sticky-сводка заказа; на mobile — свёрнутая сводка сверху.

### Секции

1. **Контакти**: телефон (маска `+38 (0__) ___-__-__`, первым полем), ім'я, прізвище, по батькові (необязательно), email (необязательно, «для чека та статусу замовлення»).
    - Имя/фамилия — **кириллицей** (требование НП к получателю): валидация `^[А-ЩЬЮЯҐЄІЇа-щьюяґєії'’ʼ\-\s]+$` + русские буквы для RU-пользователей; понятная подсказка.
2. **Доставка** (Нова Пошта):
    - Способ: Відділення / Поштомат / Кур'єр.
    - Город — combobox с поиском по локальной таблице `np_cities` (ищет по `name_uk` **и** `name_ru`, ответ < 50 мс), топ-городов сверху (Київ, Харків, Одеса, Дніпро, Львів).
    - Отделение/почтомат — combobox по `np_warehouses` (поиск по номеру «12» или улице), фильтр по типу и **максимальному весу** заказа. Опционально — карта (lazy, этап 2).
    - Курьер — улица (`Address.searchSettlementStreets`), дом, квартира.
    - Стоимость доставки: «за тарифами перевізника (≈ від 80 ₴)» или расчёт `InternetDocument.getDocumentPrice`; оплачивает получатель при получении посылки.
    - Срок: «Відправимо сьогодні/завтра/{дата обсмаження}» + `getDocumentDeliveryDate`.
3. **Оплата**:
    - «Карткою онлайн» (Visa/Mastercard, Apple Pay, Google Pay, Privat24) — LiqPay.
    - «Накладений платіж» (оплата при отриманні) — **не на старте, возможно позже**; с пометкой о комиссии НП. Автоматически скрывается: для телефонов из чёрного списка/с флагом `require_prepayment`, выше лимита суммы из настроек.
4. Промокод, комментарий, ☐ «Не телефонуйте мені для підтвердження».
5. Текст согласия со ссылками на оферту и политику конфиденциальности.
6. Кнопка «Підтвердити замовлення» (сумма на кнопке).

### Создание заказа (`PlaceOrderAction`)

1. Валидация (FormRequest) + rate limit (5/мин на IP) + honeypot.
2. Защита от двойного клика: idempotency-key из формы (уникальный ключ в кэше на 10 мин).
3. DB-транзакция: пересчёт `CartPricing`, проверка наличия (`lockForUpdate` на варианты), списание/резерв склада, фиксация промокода, snapshot позиций, `order_status_history`.
4. Сохранение UTM/gclid/fbclid из cookie первого визита.
5. Событие `OrderPlaced` → уведомления в очереди.
6. Ответ:
    - LiqPay → редирект на оплату (или встроенный LiqPay-виджет `embed` — пользователь не уходит с сайта, конверсия выше);
    - наложенный платёж → `/checkout/success/{uuid}`.

### Страница «Дякуємо»

- Номер заказа, состав, что дальше («Ми надішлемо ТТН у SMS/Viber»), предложение создать аккаунт (пароль в 1 поле).
- Если оплата картой и callback ещё не пришёл — статус «Перевіряємо оплату…» с polling (Inertia `usePoll`) до 30 сек.
- GA4 `purchase` — **ровно один раз** (флаг `analytics_sent_at`).
- Доступ к странице — по uuid + сессии (без утечки персональных данных по угаданному URL).

### Страница неудачной оплаты

«Оплата не пройшла» → «Спробувати ще раз» (новая попытка LiqPay) или «Оплатити при отриманні» (смена способа без нового заказа).

---

## 9. Интеграция «Нова Пошта»

### Клиент

`App\Services\Shipping\NovaPoshta\NovaPoshtaClient` — POST `https://api.novaposhta.ua/v2.0/json/` с `{apiKey, modelName, calledMethod, methodProperties}`; ретраи, таймауты, логирование ошибок `errors[]`/`warnings[]`, `Http::fake()` с фикстурами в тестах. API-ключ — только в `.env`.

### Используемые методы

| Задача                            | Метод                                                                                                                                                |
| --------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| Справочник городов                | `Address.getCities` (или `Address.searchSettlements` для онлайн-поиска)                                                                              |
| Справочник отделений и почтоматов | `AddressGeneral.getWarehouses` (пагинация; поля `Description` и **`DescriptionRu`**, `TypeOfWarehouse`, `PlaceMaxWeightAllowed`, координаты, график) |
| Улицы для курьера                 | `Address.searchSettlementStreets`                                                                                                                    |
| Стоимость доставки                | `InternetDocument.getDocumentPrice`                                                                                                                  |
| Срок доставки                     | `InternetDocument.getDocumentDeliveryDate`                                                                                                           |
| Получатель                        | `Counterparty.save` (PrivatePerson) → `ContactPerson`                                                                                                |
| Создание ТТН                      | `InternetDocument.save`                                                                                                                              |
| Редактирование/удаление ТТН       | `InternetDocument.update` / `InternetDocument.delete`                                                                                                |
| Реестр                            | `ScanSheet.insertDocuments`                                                                                                                          |
| Отслеживание                      | `TrackingDocument.getStatusDocuments` (до 100 ТТН за запрос, передавать телефон получателя для полной информации)                                    |
| Печать                            | ссылки на печать маркировки 100×100 (термопринтер) и экспресс-накладной из кабинета НП                                                               |

### Справочники — локально

- Команда `np:sync-directory` ежедневно ночью: города + отделения/почтоматы (десятки тысяч записей) → `np_cities`, `np_warehouses` (upsert, деактивация пропавших).
- Автокомплит в checkout работает по локальной БД: мгновенно, без лимитов API, на двух языках (НП отдаёт русские названия в `DescriptionRu`).

### Создание ТТН (из админки, одиночно и пакетно)

- Отправитель (из настроек): `Sender`, `CitySender`, `SenderAddress`, `ContactSender`, `SendersPhone`.
- Параметры: `ServiceType` (WarehouseWarehouse / WarehouseDoors; для почтомата — отделение-почтомат + обязательные габариты `OptionsSeat`), `CargoType=Parcel`, вес (сумма `shipping_weight_grams` позиций), габариты по умолчанию из настроек, `Cost` (объявленная стоимость = сумма заказа), `Description` («Кава» / «Продукти харчування»), `PayerType` (Recipient или Sender при бесплатной доставке), `PaymentMethod`.
- **Продукты**: стекло (оливковое масло, оливки) — отметка «крихке» и упаковка; **сыры и сливочное масло** — скоропортящиеся: термопакет/хладоэлементы, в жару — ограничения (только отделение, не почтомат; или пауза продаж). Нужен признак товара «потребує холоду» и правила доставки — решить на этапе 4 (вопрос владельцу, раздел 23).
- **Наложенный платёж**: `BackwardDeliveryData` (`PayerType=Recipient`, `CargoType=Money`, `RedeliveryString=сумма`) или **«Контроль оплати»** (`AfterpaymentOnGoodsCost`, дешевле, нужен договор с НП) — выбор в настройках.
- После создания: сохранить `ttn`, `ttn_ref`, статус заказа → «Відправлено», событие `OrderShipped` → SMS/Viber/email клиенту с номером и ссылкой отслеживания.

### Отслеживание (`np:track`, каждые 30–60 мин)

- Берём заказы с ТТН в нефинальных статусах, батчами по 100.
- Маппинг кодов НП → наши статусы (сверить актуальный справочник кодов в документации НП):

| Код НП (группы)  | Значение                                   | Наш статус / действие                                                                        |
| ---------------- | ------------------------------------------ | -------------------------------------------------------------------------------------------- |
| 1                | Створено, не передано                      | `shipped` (ожидает отправки)                                                                 |
| 4, 41, 5, 6, 101 | В дороге / в городе получателя / у курьера | `in_transit`                                                                                 |
| 7, 8             | Прибуло на відділення / в поштомат         | `arrived` → SMS «Посилка чекає», напоминание перед концом бесплатного хранения               |
| 9, 10, 11        | Отримано (10/11 — с денежным переводом)    | `delivered`, для COD — `payment_status=paid` после перевода → через 7 дней просьба об отзыве |
| 102, 103, 108    | Відмова одержувача                         | `refused` → `refusals_count++` у клиента, задача менеджеру                                   |
| 2, 3             | Удалено / не найдено                       | алерт менеджеру                                                                              |

- Отказы от наложки («відмовники») — частая проблема в Украине: при `refusals_count ≥ 1` — флаг «только предоплата» для этого телефона.

### Тестирование

У НП **нет песочницы**: на staging ТТН создаются реальные → тестовые ТТН сразу удалять (`InternetDocument.delete`), отдельный ключ API, отправка на своё отделение.

---

## 10. Оплата LiqPay (ПриватБанк) + наложенный платёж

### Конфиг

`config/services.php` → `liqpay.public_key`, `liqpay.private_key`, `liqpay.sandbox` (`.env`). Приватный ключ никогда не попадает на фронт и в БД.

### Создание платежа

```php
$params = [
    'version'     => 3,
    'public_key'  => $publicKey,
    'action'      => 'pay',
    'amount'      => $order->total / 100,
    'currency'    => 'UAH',
    'description' => "Замовлення №{$order->number} — Vio",
    'order_id'    => "{$order->number}-{$attempt}",   // уникален на каждую попытку оплаты
    'language'    => 'uk',                              // у LiqPay нет русского интерфейса — для ru-клиентов тоже uk
    'result_url'  => route("{$order->locale}.checkout.success", $order),
    'server_url'  => route('webhooks.liqpay'),
    'expired_date'=> now()->addHours(24)->format('Y-m-d H:i:s'),
    // 'rro_info' => [...]  // фискализация через LiqPay (см. ниже)
    // 'sandbox'  => 1      // на staging
];
$data      = base64_encode(json_encode($params));
$signature = base64_encode(sha1($privateKey.$data.$privateKey, true));
// POST на https://www.liqpay.ua/api/3/checkout (форма с data+signature) или JS-виджет LiqPayCheckout (embed/popup)
```

### Callback (`POST /webhooks/liqpay`, вне CSRF-проверки)

1. Проверить подпись: `hash_equals(base64_encode(sha1($priv.$data.$priv, true)), $signature)`.
2. Декодировать `data`, проверить `public_key`, найти платёж по `order_id`, **сверить `amount` и `currency`** с заказом.
3. **Идемпотентность**: транзакция + `lockForUpdate` на заказ; повторный callback с тем же статусом — ничего не делает. Сырой payload — в `payments.raw_payload`.
4. Маппинг статусов:
    - `success` → `paid` (+ `paid_at`, событие `PaymentReceived`);
    - `sandbox` → `paid` только при `liqpay.sandbox=true`;
    - `failure`, `error` → `failed`;
    - `reversed` → `refunded`;
    - `wait_accept` → деньги списаны, но магазин не активирован → `paid` + флаг/алерт;
    - `processing`, `3ds_verify`, `wait_secure`, `prepared` и т.п. → `pending`.
5. Быстро ответить 200, тяжёлую работу (письма, фискализация, аналитика) — в очередь.

### Страховка

- `payments:check-pending` каждые 10 мин: платежи в `pending` > 15 мин → LiqPay Request API (`action=status`, `https://www.liqpay.ua/api/request`) — на случай потерянного callback.
- В админке: **возврат** (полный/частичный, `action=refund`), повторная отправка ссылки на оплату клиенту (SMS/email/Viber).
- Неоплаченные заказы не отменяем автоматически сразу: статус «Очікує оплату» → напоминание клиенту через 1 ч → задача менеджеру через 24 ч.

### Фискализация (ПРРО) — согласовать с бухгалтером!

- При приёме оплаты картой онлайн, как правило, нужно выдать **фискальный чек** (ПРРО). Варианты: встроенная фискализация LiqPay (параметр `rro_info` с позициями и `delivery_emails`) или **Checkbox** (популярный ПРРО с API — фискализируем в очереди на событие `PaymentReceived`, чек — клиенту на email/SMS).
- Для наложенного платежа чек выдаёт платёжный посредник НП (NovaPay) — уточнить у бухгалтера под вашу группу ФОП.
- Заложить интерфейс `FiscalizationDriver` (`liqpay` | `checkbox` | `null`), чтобы переключаться без переписывания.

### Этап 2

- Регулярные платежи для **подписки на кофе** (`action=subscribe` / рекуррентные платежи по токену — требуют активации у банка).
- «Оплата частинами» ПриватБанка через LiqPay — для дорогих аксессуаров (кофемолки).

---

## 11. Жизненный цикл заказа и уведомления

### Статусы

`OrderStatus`: `new` → `awaiting_payment` → `confirmed` → `processing` (обжарка/сборка) → `shipped` → `in_transit` → `arrived` → `delivered` → `completed`; ветки: `cancelled`, `refused`, `returned`. Заказ с товарами под заказ начинается с `awaiting_stock` и после «Товар надійшов» (подтверждение цен) идёт в `awaiting_payment` / `new`.
`PaymentStatus` (отдельно!): `pending`, `paid`, `failed`, `refunded`, `partially_refunded`, `cod_pending`, `cod_paid`.

- Переходы — только через `OrderStateMachine` (разрешённые переходы, запись в `order_status_history`, activity log, события).
- Отмена → возврат остатков на склад, освобождение промокода, refund для оплаченных (с подтверждением).

### Уведомления (все в очереди, на языке заказа `orders.locale`)

| Событие                      | Клиент                                     | Магазин                                                                                                           |
| ---------------------------- | ------------------------------------------ | ----------------------------------------------------------------------------------------------------------------- |
| Заказ создан                 | Email + SMS/Viber «Замовлення №… прийнято» | **Telegram-бот** в чат менеджеров (сумма, состав, телефон, ссылка в админку) + уведомление Filament (колокольчик) |
| Оплата получена              | Email с чеком                              | Telegram                                                                                                          |
| ТТН создана                  | SMS/Viber с ТТН и ссылкой отслеживания     | —                                                                                                                 |
| Прибыло в отделение          | SMS/Viber «Посилка чекає у відділенні №…»  | —                                                                                                                 |
| Скоро конец хранения         | SMS/Viber-напоминание                      | —                                                                                                                 |
| Отказ                        | —                                          | Telegram + задача                                                                                                 |
| Через 7 дней после получения | Email «Оцініть каву» (ссылка на отзыв)     | —                                                                                                                 |
| Товар снова в наличии        | Email/SMS подписчикам                      | —                                                                                                                 |

- Email: Laravel Mailables в стиле бренда (markdown + своя тема), `User implements HasLocalePreference`, `Notification::locale($order->locale)`. Провайдер: Postmark / Amazon SES / Resend. SPF + DKIM + DMARC обязательно.
- SMS + Viber: украинские провайдеры **TurboSMS** / AlphaSMS (каскад Viber → SMS, Viber дешевле и популярнее). Интерфейс `SmsChannel` — провайдер меняется в настройках.
- Telegram: бот + chat_id в настройках (бесплатно и мгновенно).

---

## 12. Поиск по сайту

- Laravel Scout, старт — драйвер `database` (без доп. инфраструктуры), при росте каталога / для опечаток — **Meilisearch** (смена конфига).
- Индексируем **оба языка в одной записи**: `name_uk`, `name_ru`, `sku`, страна, ноты вкуса, категории → русский запрос находит товар на украинской странице и наоборот.
- Синонимы (редактируются в админке): кава=кофе, зерно=зерна=зернах, мелена=молотый, еспресо=эспрессо=espresso, ефіопія=эфиопия=ethiopia, турка=джезва, дріп=дрип=drip; продукты: олія=масло (по-русски «масло» — и олія, и вершкове масло), оливки=маслини=маслины, макарони=макароны=паста, тунець=тунец=tuna.
- Исправление раскладки (`rfdf` → `кава`) и транслита (`kava` → `кава`).
- Автокомплит в шапке (debounce 200 мс): товары с фото и ценой, категории, статьи; Enter → `/search?q=` (noindex, follow).
- Логирование запросов без результатов → отчёт в админке (идеи для ассортимента и SEO).

---

## 13. Личный кабинет

- Вход/регистрация (Fortify, уже есть): email + пароль, passkeys, 2FA. Этап 2 — **вход по телефону с OTP по SMS** (в Украине привычнее).
- Разделы (стиль витрины, noindex):
    - Огляд: последние заказы, бонусы (этап 2);
    - **Замовлення**: список, детали, таймлайн статусов, трекинг НП, **«Повторити замовлення»** (кофе покупают регулярно — ключевая кнопка);
    - Адреси доставки (сохранённые отделения НП);
    - Обране (wishlist);
    - Профіль, безопасность (пароль, passkeys, 2FA — переиспользовать существующие компоненты в новом стиле);
    - Подписки на рассылку.
- Гостевые заказы привязываются к аккаунту по подтверждённому телефону/email.
- Страница `/track` для гостей: номер заказа + телефон → статус и ТТН.

---

## 14. Админка (Filament 5)

### Общее

- Панель `/admin`, `canAccessPanel()` по ролям; **MFA обязательна** (встроена в Filament); украинский язык интерфейса.
- Брендинг: `->colors(['primary' => Color::hex('#4F5B3A')])`, `->font('Manrope')`, логотип.
- Глобальный поиск: заказы по номеру/телефону/ТТН, товары по названию/SKU, клиенты по телефону.
- Переводимые ресурсы — оба языка рядом во вкладках формы (`title.uk` / `title.ru`), а не переключатель `lara-zeus/spatie-translatable`: его авторы сами не рекомендуют переключатель для сложных полей, а редактор сразу видит пропущенный перевод. Колонка-индикатор «RU-версія» (сделано в `PageResource`) + фильтр «без перекладу». `lara-zeus/spatie-translatable` можно удалить из `composer.json`.
- Роли (Shield): **Адміністратор** (всё), **Менеджер** (заказы, клиенты, отзывы), **Контент/SEO** (каталог, страницы, блог, SEO), **Склад** (заказы к отправке, ТТН, печать).
- Activity log на заказах, товарах, ценах, настройках.
- Prod: `php artisan filament:optimize` в деплое.

### Дашборд (виджеты)

- Выручка сегодня / 7 / 30 дней (сравнение с прошлым периодом), число заказов, средний чек.
- График продаж по дням, доля LiqPay vs наложка, доля UA vs RU-версии сайта (из `orders.locale`).
- «Потребують дії»: новые заказы, неоплаченные > 1 ч, без ТТН > 24 ч, отказы.
- Топ товаров, остатки ниже минимума, отзывы на модерации, поисковые запросы без результатов.

### Каталог

- **Товари**: таблица (фото, название, SKU, цена от, остаток, статус, категории, рейтинг, индикатор перевода); фильтры; bulk-действия (активировать/скрыть, сменить категорию, изменить цену на %, сделать «Хіт»); Import/Export (встроенные Filament Importer/Exporter, CSV/XLSX, в очереди) для цен и остатков.
    - Форма — вкладки: _Основне_ (название, описания, категории, тип) · _Варіанти_ (repeater: вес, SKU, цена, старая цена, себестоимость, остаток, наличие) · _Профіль кави_ (страна, регион, ферма, высота, сорт, обработка, обжарка, SCA, шкалы 1–5, ноты вкуса, методы заваривания, доступные помолы) · _Фото_ (медиатека, сортировка, alt на 2 языках) · _SEO_ (slug UA/RU с транслитом, title/description со счётчиками, H1, **превью сниппета Google**, предупреждение при смене slug: «старий URL отримає 301») · _Пов'язані_ (кросс-сейл, похожие).
    - Действия: «Переглянути на сайті (UA/RU)», «Дублювати».
- **Категорії**: дерево с drag-n-drop сортировкой, SEO-поля, SEO-текст, FAQ.
- **Атрибути** и значения (страны, обработки, ноты вкуса с цветом), флаги «фільтр» / «можна посадкову».
- **SEO-посадкові** (FilterLanding).
- **Помели**.
- **Відгуки**: модерация (одобрить/скрыть), ответ магазина, фото, «перевірена покупка».

### Продажи

- **Замовлення**:
    - Вкладки-статусы со счётчиками: Нові · Очікують оплату · Оплачені · До відправки · Відправлені · Доставлені · Відмови · Скасовані.
    - Колонки: №, дата, клиент, телефон (клик = звонок), сумма, бейдж оплаты, способ доставки, город/отделение, ТТН (ссылка отслеживания), статус НП, язык.
    - Фильтры: даты, оплата, доставка, статус, город, промокод, источник (utm).
    - Страница заказа: клиент, доставка, позиции, итоги, платежи (с сырым payload), таймлайн статусов, внутренние заметки, история активности.
    - Действия: **«Створити ТТН»** (модалка с предзаполненными весом/габаритами/объявленной стоимостью/наложкой), **«Друк маркування»**, «Оновити статус НП», «Змінити статус», **«Повернення коштів LiqPay»** (полный/частичный), «Надіслати посилання на оплату», «Редагувати позиції» (до отправки, с пересчётом), «Скасувати».
    - Bulk: создать ТТН пачкой, печать маркировок пачкой, добавить в реестр, сменить статус.
    - **Ручное создание заказа** (заказы по телефону/«купити в 1 клік»).
- **Клієнти**: заказы, LTV, средний чек, счётчик отказов, флаги «чорний список» / «тільки передоплата», заметки.
- **Промокоди**: тип, значение, мин. сумма, даты, лимиты, применимость, статистика использований.
- **Брошені кошики** (этап 2): контакты, состав, статус напоминаний.

### Контент

- **Сторінки**: конструктор блоков (Filament Builder: hero, текст, картинка+текст, карусель товаров, FAQ, CTA, галерея) → рендер React-компонентами `content/blocks/*` в стиле витрины. Лендинги без программиста.
- **Блог**: статьи (rich editor с вставкой блока товаров), рубрики, авторы.
- **Головна сторінка**: порядок и наполнение секций.
- **Меню**: шапка, мега-меню каталога, футер (дерево).
- **Банери** и announcement bar с датами показа и по языкам.
- **FAQ**.

### SEO

- **Редіректи** (CRUD + импорт CSV + счётчик срабатываний).
- **Журнал 404** с действием «Створити редірект».
- **Шаблони мета-тегів** по типам и языкам.
- Действия «Перегенерувати sitemap», «Перегенерувати фіди».
- Отчёт «Сторінки без перекладу / без meta description / з дублями title».

### Налаштування (spatie/laravel-settings)

- _Загальні_: название, телефоны, email, график, соцсети, адрес самовывоза.
- _Доставка_: данные отправителя НП (refs), габариты/вес по умолчанию, **порог бесплатной доставки**, наложка вкл/выкл + макс. сумма, COD vs «Контроль оплати», время отсечки «відправка сьогодні до 15:00», дни обжарки.
- _Оплата_: LiqPay sandbox вкл/выкл, способы оплаты (ключи — только в `.env`), фискализация.
- _Сповіщення_: email менеджеров, Telegram chat_id, SMS/Viber-провайдер и шаблоны сообщений (UA/RU).
- _Аналітика_: GTM ID, Meta Pixel ID, verification-коды.
- _Юридичні_: реквизиты ФОП/ТОВ для футера и оферты.

---

## 15. Производительность

### Цели (mobile, 4G, из Киева)

| Метрика               | Цель                                                   |
| --------------------- | ------------------------------------------------------ |
| TTFB                  | ≤ 300 мс (с Octane ≤ 150 мс)                           |
| LCP                   | ≤ 2.0 с                                                |
| INP                   | ≤ 200 мс                                               |
| CLS                   | ≤ 0.05                                                 |
| JS начальной загрузки | ≤ 170 KB gzip                                          |
| Lighthouse mobile     | ≥ 90 (Performance, SEO, Accessibility, Best Practices) |

### Сервер

- Inertia SSR как постоянный процесс (`php artisan inertia:start-ssr` под Supervisor/systemd) + health-check и алерт при падении (фоллбэк SEO-тегов из 3.6 страхует).
- Redis для cache/session/queue; Horizon.
- `php artisan optimize` + `filament:optimize` в деплое; OPcache с preload.
- Octane (FrankenPHP) — когда фундамент стабилен (следить за статическим состоянием в сервисах).
- Кэш данных (не HTML): дерево категорий, меню, настройки, резолвер URL, карточки товаров — tagged cache со сбросом в observers.
- `Model::preventLazyLoading()` в dev/тестах, eager loading, индексы, `EXPLAIN` тяжёлых запросов каталога/фильтров.
- Пагинация каталога — `simplePaginate`/cursor, где не нужен общий count.

### Фронт

- Code splitting по страницам (Inertia), `React.lazy` для тяжёлого: zoom галереи, карта НП, форма отзыва, cookie-баннер.
- Inertia: **`<Link prefetch>`** для карточек и меню, **deferred props** и `WhenVisible` для блоков ниже первого экрана, merge props для «Показати ще».
- React Compiler уже включён (`react({ compiler: true })`).
- Иконки lucide — только именованные импорты.

### Изображения

- spatie/medialibrary конверсии: `thumb` 160, `card` 480/720, `product` 1080, `zoom` 2000 — в **AVIF + WebP**, `srcset`/`sizes`, `<picture>`.
- Явные `width`/`height`/`aspect-ratio` → нет CLS; LQIP (размытый плейсхолдер/доминантный цвет).
- `loading="lazy"` везде кроме LCP-картинки (`fetchpriority="high"`, preload на странице товара и hero).
- Раздача через Cloudflare/CDN с `Cache-Control: public, max-age=31536000, immutable`.

### Шрифты

- Manrope + Playfair Display (400–700) с сабсетами **latin + latin-ext + cyrillic** (украинские Ґ, Є, І, Ї — в cyrillic; знак **₴ (U+20B4) — только в latin-ext**), самохостинг через `@fonts` (laravel-vite-plugin), `font-display: swap`, preload только 400 обоих шрифтов (~74 KB), метрики fallback через `fontaine` (`size-adjust`) против CLS.

### Сторонние скрипты

- GTM / Pixel / Clarity — грузить после первого взаимодействия или `requestIdleCallback`, никаких синхронных скриптов в `<head>`.
- Чат-виджеты и колл-трекинг — только lazy.

### Контроль

- Lighthouse CI в GitHub Actions с бюджетами (падает сборка при регрессе).
- Core Web Vitals (CrUX) в Search Console + RUM через `web-vitals` → GA4.

---

## 16. Аналитика и маркетинг

- **GA4 через GTM**, ecommerce-события в `dataLayer`: `view_item_list`, `select_item`, `view_item`, `add_to_cart`, `remove_from_cart`, `view_cart`, `begin_checkout`, `add_shipping_info`, `add_payment_info`, `purchase`.
    - `item_id` = SKU, `item_name` **всегда на украинском** (единые отчёты независимо от языка страницы) + параметр `site_language`.
    - `purchase` для LiqPay дублировать **серверно** (GA4 Measurement Protocol на callback) с дедупликацией по `transaction_id`.
- **Meta Pixel + Conversions API** (дедуп по `event_id`), Google Ads conversion + Enhanced Conversions.
- **Consent Mode v2** + cookie-баннер (lazy, не влияет на LCP).
- UTM/gclid/fbclid первого касания → cookie → в заказ → отчёт «источники заказов» в админке.
- Microsoft Clarity (бесплатные тепловые карты) — по необходимости.
- **Фиды** (команда `feeds:generate`, каждые 4–6 ч, статикой):
    - Google Merchant Center (бесплатные листинги + Shopping-реклама), язык фида — uk;
    - Facebook/Instagram Catalog;
    - **Hotline.ua** (XML) и **Prom.ua** (YML) — украинские агрегаторы/маркетплейсы, этап 2;
    - Rozetka Marketplace — этап 3.
- Email-маркетинг: SendPulse или eSputnik (украинские сервисы), double opt-in, сегменты по языку.
- Колл-трекинг (Ringostat/Binotel) — этап 2.

---

## 17. Безопасность и надёжность

- LiqPay callback: подпись, сверка суммы, идемпотентность, исключение только этого маршрута из CSRF, allowlist IP LiqPay в WAF Cloudflare (не заблокировать callback bot-защитой!).
- Rate limiting: checkout (5/мин), «купити в 1 клік», отзывы, промокоды (10/мин — защита от перебора), автокомплит НП (60/мин), поиск, логин.
- Honeypot на всех публичных формах; Cloudflare Turnstile — только если пойдёт спам.
- Админы: MFA, роли, activity log, опционально allowlist IP для `/admin`.
- Секреты только в `.env` / секретах хостинга.
- Персональные данные: доступ по ролям, политика хранения, удаление аккаунта (уже есть в стартере).
- Бэкапы: `spatie/laravel-backup` ежедневно (БД + медиа) в S3-совместимое хранилище (Cloudflare R2 / Backblaze B2), хранение 30 дней, **тестовое восстановление раз в месяц**.
- Мониторинг: Nightwatch или Sentry (ошибки + медленные запросы), uptime (сайт, SSR, heartbeat очереди и scheduler) с алертами в Telegram.
- Dependabot для composer/npm (`.github` уже есть).
- Security headers: HSTS, `X-Content-Type-Options`, `Referrer-Policy`, CSP (с учётом LiqPay, GTM).

---

## 18. Юридические требования (Украина) — согласовать с юристом/бухгалтером

- [ ] Украинская версия по умолчанию и не меньше по содержанию (раздел 3.1).
- [ ] Реквизиты продавца в футере и на странице контактов (ФОП/ТОВ, код, адрес, контакты) — законы «Про електронну комерцію», «Про захист прав споживачів».
- [ ] **Публічна оферта** / Публичная оферта.
- [ ] **Політика конфіденційності** + согласие на обработку персональных данных (Закон «Про захист персональних даних»).
- [ ] **Повернення та обмін**: продовольственные товары надлежащего качества обмену/возврату не подлежат (Постанова КМУ №172) — указать явно; товары ненадлежащего качества и аксессуары — по закону о защите прав потребителей (14 дней для непродовольственных).
- [ ] ПРРО/фискальные чеки для онлайн-оплаты (раздел 10).
- [ ] Цены в гривнах, финальная цена видна до оформления, условия доставки до подтверждения заказа.
- [ ] Cookie-баннер / согласие на аналитику.
- [ ] Маркировка продукции на фото/в описании (состав, вес нетто, срок годности, дата обжарки, производитель).
- [ ] **Информация о пищевых продуктах при продаже онлайн** (Закон «Про інформацію для споживачів щодо харчових продуктів»): обязательные сведения — назва, склад, алергени, кількість нетто, умови зберігання, харчова цінність, виробник/імпортер, країна походження — должны быть доступны **до покупки** (на сайте), дата придатності — при доставке. Поля и блок на странице товара уже есть (этап 2) — заполнить по этикеткам и сверить перечень с юристом.

---

## 19. Тестирование

- **Pest feature-тесты**:
    - резолвер URL (uk/ru), 301 при смене slug, 301-нормализация, 404 + лог;
    - SEO: canonical self, hreflang-пары, `noindex` на системных страницах и фильтрах, sitemap с `xhtml:link` (через фоллбэк в Blade — SSR в тестах не нужен);
    - корзина: добавление, слияние при логине, пересчёт цены, промокоды (все типы и ограничения);
    - checkout: валидация (кириллица, телефон), idempotency, списание остатков, rate limit;
    - LiqPay: формирование data/signature, callback — верная/неверная подпись, неверная сумма, повторный callback, все статусы;
    - НП: клиент (`Http::fake` + фикстуры), синхронизация справочников, создание ТТН, маппинг статусов трекинга, отказ → флаги клиента;
    - уведомления (`Notification::fake`), очереди (`Queue::fake`);
    - Filament: рендер ресурсов, создание/редактирование, кастомные действия (Livewire-тесты), доступ по ролям.
- **Pest browser-тесты** (Playwright): e2e «каталог → корзина → checkout → LiqPay sandbox», переключение языка сохраняет страницу, mobile viewport.
- Статический анализ: Larastan, Pint, `vp check`, `tsc` — уже в `composer ci:check`.
- Lighthouse CI с бюджетами.
- Тесты на той же СУБД, что прод (JSON-запросы MySQL/PG отличаются от SQLite).

---

## 20. Инфраструктура и деплой

- **Окружения**: local (Herd, Windows), staging (basic auth + noindex, LiqPay sandbox, отдельный ключ НП), production.
- **Prod**: PHP 8.4, MySQL 8.4 / PostgreSQL 17, Redis, Node 22+ (SSR), процессы: Horizon, SSR, scheduler (`schedule:run` каждую минуту), опц. Octane.
- **Хостинг**: Laravel Cloud (в `boost.json` уже есть skill `deploying-to-cloud`; регион Франкфурт; проверить поддержку постоянного SSR-процесса) **или** Forge + VPS (Hetzner/DigitalOcean, Франкфурт). Серверы в ЕС — стабильнее, чем дата-центры в Украине при отключениях света; задержка до Киева ~25–35 мс.
- **Cloudflare**: DNS, SSL Full (strict), HTTP/3, Brotli, кэш `/build/*` и медиа, HTML не кэшировать (персональная корзина), WAF (не блокировать Googlebot и LiqPay).
- **Zero-downtime деплой**: `composer install --no-dev -o` → `npm ci && npm run build:ssr` → `migrate --force` → `optimize` → `filament:optimize` → `horizon:terminate` → перезапуск SSR.
- **CI (GitHub Actions)**: lint + types + тесты + Lighthouse CI на PR; деплой на staging из `develop`, на прод — из `main` по тегу.
- **Расписание (scheduler)**:

| Задача                                           | Частота         |
| ------------------------------------------------ | --------------- |
| `np:track` — статусы ТТН                         | каждые 30 мин   |
| `payments:check-pending` — статусы LiqPay        | каждые 10 мин   |
| `carts:remind-abandoned` (этап 2)                | каждый час      |
| `np:sync-directory` — города/отделения           | ежедневно 03:00 |
| `sitemap:generate`                               | ежедневно 04:00 |
| `feeds:generate`                                 | каждые 6 ч      |
| `reviews:request` — просьба об отзыве            | ежедневно 11:00 |
| `model:prune` (корзины, 404-лог)                 | ежедневно       |
| `backup:run` / `backup:clean` / `backup:monitor` | ежедневно       |

---

## 21. Дорожная карта (1 full-stack разработчик, ~11–12 недель до запуска)

### Этап 0 — Фундамент (неделя 1)

- [x] PHP ^8.4 в composer.json; `.env`: `uk`, `Europe/Kyiv`, `APP_NAME=Vio`
- [ ] MySQL/PG + Redis локально (в Herd Free их нет — пока SQLite + database-кэш; переключение — только `.env`)
- [x] `boost:install` (агент `claude_code` в `boost.json`, гайдлайны в `CLAUDE.md`, 8 skills, MCP через `BOOST_PHP_EXECUTABLE_PATH`) + правила проекта `.ai/guidelines/vio.md`
- [x] Шрифты: Manrope + Playfair (latin, latin-ext для ₴, cyrillic), `fontaine`, preload только 400; `.storefront-theme`
- [x] Витрина только светлая: `dark:` не действует внутри `.storefront-theme`, кремовый фон без вспышки
- [x] laravel-lang (uk/ru: валидация, auth, пароли, пагинация), `Locale` enum, `SetLocale` (язык из URL), `lang/{uk,ru}/storefront.php`, once-prop `translations`, `useTrans()`, `formatMoney()`/`formatPhone()`; шапка и корзина переведены, логотип больше не `<h1>`
- [x] Filament 5 (`/admin`): оливковая палитра, Manrope, украинский интерфейс, MFA (обязательна в production), доступ по `is_admin`, `php artisan vio:admin {email}`
- [ ] Shield + settings + medialibrary + translatable — ставим на этапах, где они используются (1–2, 6)
- [ ] Чистка стартера: `dashboard` → `account` (этап 7); title-шаблон и SEO-фоллбэк — ✅ сделано на этапе 1 (`laravel/head`)
- [ ] CI: lint/types/tests уже в `.github/workflows/tests.yml`; staging-окружение

### Этап 1 — Мультиязычность и SEO-ядро (неделя 2)

- [x] Таблица `urls` + трейт `HasUrls` (история адресов → 301), `ResolveUrlController` через `Route::fallback`, `RemoveTrailingSlash`, заглавные буквы → 301
- [x] `routes/storefront.php` дважды: `ru.*` под `/ru` и украинские имена без префикса; `useLocalizedRoute()`
- [x] `laravel/head` (вместо `SeoManager`): title/description/canonical/robots/OG/Twitter, JSON-LD (Organization, WebSite, BreadcrumbList), `HreflangTags` (hreflang + og:locale), `noindex`-middleware; хлебные крошки (UI + схема)
- [x] Первая SEO-сущность — CMS-страницы (`Page`, translatable) + `PageResource` в Filament (оба языка во вкладках, транслитерация slug, проверка занятых/системных адресов) + сидер 6 базовых страниц
- [x] Переключатель «UA / RU» (та же страница или главная другого языка) + клиентская плашка-подсказка (cookie на год, без редиректов)
- [x] Redirects (CRUD, счётчик), журнал 404 (`defer()`, фильтр мусора, автоочистка 90 дней, действие «Створити редірект»), динамический robots.txt, sitemap index + разделы с `xhtml:link`
- [x] Страница ошибок витрины (404 и др.) на языке URL; заголовки страниц кабинета/входа на сервере
- [x] Тесты SEO-ядра (локализация, head, резолвер, редиректы, 404, sitemap, robots, админка)
- [ ] Отложено: OG-картинка по умолчанию, `X-Robots-Tag` + basic auth на staging, http→https и www→без www — на уровне сервера (этап 8/деплой)

### Этап 2 — Каталог (недели 3–4)

- [x] Миграции и модели каталога, enum-ы, фабрики и сидеры с реальными кофейными данными (UA+RU)
- [x] Filament: товары (все вкладки), варианты, категории (дерево), атрибуты, помолы, SEO-посадочные, импорт/экспорт (цены и остатки вариантов по артикулу, CSV/XLSX через очередь)
- [x] Страницы категории (фильтры, сортировка, пагинация, посадочные), товара, главной — из БД, адаптация компонентов Boty под кофе
- [x] Медиа-конверсии AVIF/WebP, адаптивные картинки (конверсии в очереди — на проде нужен воркер, этап 8)
- [x] Поиск (синонимы + раскладка + транслит + основы слов), автокомплит. Отклонение от §12: вместо Scout — свой `ProductSearch` (LIKE по `products.search_text`, оба языка); Scout + Meilisearch — когда каталог вырастет
- [x] Продукты рядом с кофе: тип `grocery`, фасовка в г или мл (`unit` + `net_quantity`, цена за 100 г/мл), вкладка «Склад і харчова цінність» и блок на странице товара, характеристика «Бренд» (+ `brand`/`gtin` в JSON-LD), «обжарим под заказ» только для кофе, категории и демо-товары в сидере, синонимы поиска
- [ ] Отложено: синонимы в админке (пока константа `SearchQuery::SYNONYMS`), журнал запросов без результатов, статьи в автокомплите (появятся с блогом)

### Этап 3 — Корзина и checkout (недели 5–6)

- [x] Серверная корзина (`carts`/`cart_items`, cookie `cart_token`, слияние при входе, `model:prune`), `CartPricing` (цены/наличие/видимость заново на каждом ответе, общий prop `cart`), промокоды (процент/сумма, сроки, лимит, мин. сумма; ресурс «Маркетинг → Промокоди»), drawer + страница `/cart` (noindex), прогресс до минимальной суммы (`config/shop.php`, `SHOP_MIN_ORDER_TOTAL`), апселл (`з цим купують` + хиты, deferred)
- [ ] Отложено по корзине: optimistic updates (сейчас каждое изменение ждёт ответа сервера), смена помола прямо в корзине, плашка «цена изменилась с момента добавления»
- [x] Checkout-страница `/checkout` (noindex; контакты кириллицей, телефон → E.164, НП: відділення/поштомат/кур'єр — пока текстом, комбобоксы на этапе 4; только «Карткою онлайн»; honeypot, throttle, idempotency-key), `App\Actions\Orders\PlaceOrder` (транзакция, блокировки, повторная проверка минимума, отказ при изменении суммы/наличия/промокода, списание склада, учёт промокода), страница «Дякуємо» `/checkout/thank-you/{uuid}` (только для браузера, оформившего заказ, или владельца)
- [x] Заказы: `orders`/`order_items` (снимки названий uk+ru, фасовки, помола, цены)/`order_status_changes`, enum-ы `OrderStatus`/`PaymentStatus`/`PaymentMethod`/`DeliveryMethod`, `OrderStateMachine` (разрешённые переходы, история, отмена возвращает склад и промокод), Filament «Продажі → Замовлення» (список, карточка, «Змінити статус»)
- [ ] Отложено: страница неудачной оплаты и переход на оплату — с LiqPay (этап 5); событие `OrderPlaced` и уведомления — этап 6; UTM/gclid — этап 8

### Этап 4 — Нова Пошта (неделя 7)

- [x] Клиент `App\Support\NovaPoshta\NovaPoshtaClient` (ретраи только для чтения, ключ в `.env`, `config/novaposhta.php`), `np:sync-directory` каждую ночь → `np_cities` (~11 тыс.) / `np_warehouses` (~53 тыс.: отделения + пункты в магазинах как `branch`, почтоматы; drop-off и фулфилмент пропускаются; пропавшие выключаются, не удаляются), поиск по колонке `search` в нижнем регистре (SQLite `LIKE` не понимает регистр кириллицы), комбобоксы в checkout (город uk/ru, отделение/почтомат с фильтром по весу корзины, улица — живой API с кешем; при недоступности API улицу можно ввести вручную), заказ хранит refs и названия на языке страницы
- [x] Оценка стоимости и срока в checkout (`getDocumentPrice` / `getDocumentDeliveryDate`, кеш 6 ч, нужен `NOVA_POSHTA_SENDER_CITY_REF`), создание ТТН (`CreateWaybill`: получатель → адрес для курьера → ТТН, габариты для почтомата, статус → «Відправлено»; одиночно из карточки и пакетно), удаление ТТН до передачи (`Shipped → Processing`), печать ТТН/маркировки 100×100/реестра через сервер (ключ не уходит в браузер), реестр (`ScanSheet.insertDocuments`); `np:sender` подсказывает refs отправителя
- [x] Трекинг `np:track` каждые 30 мин (7:00–23:00): коды НП → `NpTrackingStatus` → `in_transit` / `arrived` / `delivered` / `refused`, статус назад не откатывается, «не найдено/удалено» — в лог
- [ ] Отложено: счётчик отказов и флаг «только предоплата» — с клиентами (этап 6, пока нет наложки, он ничего не меняет); уведомления «ТТН создана / прибыло» — этап 6; сохранённые адреса — кабинет (этап 7); карта отделений — после запуска; правила для сыров/масла (вопрос 11); создание ТТН, печать и реестр ещё не проверены на живом API — нужны данные отделения отправки

### Товары под заказ (сделано)

- [x] Автоматически: вариант «В наявності» с учётом остатка (`track_stock`, у новых включён) при остатке ≤ 0 сам становится «Під замовлення / Под заказ» (`ProductVariant::stockStatus()`); сначала продаётся то, что на полке, остальное — под заказ. Вручную: «Під замовлення» — всегда под заказ (любой тип товара), «Немає в наявності» — снять с продажи
- [x] Срок один на весь магазин: 3–6 дней (`SHOP_BACKORDER_MIN_DAYS` / `SHOP_BACKORDER_MAX_DAYS`, `BackorderTime`); в заказе `orders.backorder_days` = максимум. Остаток уходит в минус (= сколько должны покупателям), отмена заказа возвращает всё. JSON-LD `BackOrder`; фильтр «Тільки в наявності» такие товары не показывает
- [x] Витрина: «відправимо протягом 3–6 днів» и «ми зателефонуємо, щоб уточнити ціну та наявність» на странице товара, в карточке, корзине, checkout и на странице «дякуємо»; итог — «орієнтовно». Менеджер звонит всегда: галочка «не дзвонити» скрыта, а `do_not_call` у заказа под заказ всегда false
- [x] Checkout: если есть и наличие, и под заказ — выбор «Усе разом» (один заказ `awaiting_stock`) или «Частинами» (наличие — обычный заказ сразу, под заказ — второй заказ `parent_id` → первый, скидка делится пропорционально, промокод учитывается один раз); отказ, если количество «под заказ» изменилось с момента показа страницы
- [x] Админка: позиции с бейджем «Під замовлення» (`order_items.is_backorder`), ожидаемая дата, ссылки между частями; действие «Товар надійшов» (`ConfirmBackorder`): подтвердить/изменить цены → пересчёт сумм → дальше по обычному пути (оплата)
- [ ] Отложено: уведомление покупателю «товар надійшов, ціну підтверджено» и ссылка на оплату — с LiqPay (этап 5) и уведомлениями (этап 6)

### Этап 5 — LiqPay и фискализация (неделя 8)

- [ ] Платёж (redirect/виджет), callback, check-pending, возвраты, повторная ссылка на оплату
- [ ] Наложенный платёж / «Контроль оплати»
- [ ] Фискализация (LiqPay `rro_info` или Checkbox) — после консультации бухгалтера

### Этап 6 — Админка заказов и уведомления (неделя 9)

- [ ] Ресурс заказов полностью (вкладки, действия, bulk, ручной заказ), клиенты, дашборд-виджеты
- [ ] Email-шаблоны (UA/RU), SMS/Viber, Telegram-бот, уведомления Filament

### Этап 7 — Кабинет, отзывы, контент (неделя 10)

- [ ] Кабинет (заказы, повтор заказа, адреса, избранное, профиль) в стиле витрины, `/track`
- [ ] Отзывы (форма, модерация, rating в JSON-LD), «повідомити про наявність»
- [ ] CMS-страницы на блоках, блог, меню, баннеры, FAQ; юридические страницы

### Этап 8 — Аналитика, фиды, скорость, QA (неделя 11)

- [ ] GTM/GA4 ecommerce, серверный purchase, Pixel + CAPI, Consent Mode, UTM-атрибуция
- [ ] Фид Google Merchant Center
- [ ] Аудит производительности до целевых метрик, Lighthouse CI, Octane (опционально)
- [ ] Browser-тесты e2e, нагрузочный прогон каталога/checkout

### Этап 9 — Наполнение и запуск (неделя 12)

- [ ] Контент: товары, фото, SEO-тексты категорий, 5–10 статей-гайдов — **на обоих языках**, вычитка
- [ ] Чеклист запуска (раздел 22), продакшн, Search Console, Merchant Center

### После запуска (этапы 2–3)

- Подписка на кофе (рекуррентные платежи), квиз «Підбери свою каву», программа лояльности/бонусы, реферальная программа
- Брошенные корзины, вход по телефону (OTP), карта отделений НП
- Hotline / Prom / Rozetka фиды, колл-трекинг, Meilisearch
- Подарочные сертификаты, B2B-кабинет с оптовыми ценами для HoReCa
- Укрпошта / Meest как дополнительная доставка (архитектура `ShippingProvider` закладывается сразу)

---

## 22. Чеклист перед запуском

**SEO**

- [ ] Каждая индексируемая страница: уникальные title/description/H1 на обоих языках
- [ ] canonical = self; hreflang `uk-UA`/`ru-UA`/`x-default` взаимные; `<html lang>` корректный
- [ ] Просмотр исходного кода (`curl`, не DevTools): контент, мета и JSON-LD есть в HTML (SSR работает)
- [ ] Sitemap валиден, отправлен в Search Console; robots.txt проверен
- [ ] Rich Results Test: Product, Breadcrumb, Organization без ошибок
- [ ] Нет авто-редиректов по языку/IP; переключатель ведёт на ту же страницу
- [ ] 301 со старого сайта (если есть), нет цепочек редиректов, нет битых ссылок (Screaming Frog)
- [ ] Staging закрыт от индексации, прод — открыт (снять `noindex`!)

**Коммерция**

- [ ] Реальный платёж LiqPay (не sandbox) + возврат; callback доходит через Cloudflare
- [ ] Тестовая ТТН создана, отслеживается, удалена; наложка проверена
- [ ] Все письма/SMS/Viber/Telegram на обоих языках
- [ ] Фискальный чек приходит (если подключено)
- [ ] Промокоды, бесплатная доставка, остатки, отмена заказа с возвратом остатков

**Техника**

- [ ] Lighthouse mobile ≥ 90 на главной, категории, товаре, checkout
- [ ] SSR, Horizon, scheduler под супервизором; алерты работают
- [ ] Бэкап снят и восстановлен на тестовой БД
- [ ] Ошибки отправляются в Nightwatch/Sentry; `APP_DEBUG=false`
- [ ] Security headers, HTTPS, HSTS

**Юридическое**

- [ ] Оферта, политика конфиденциальности, возврат, реквизиты, cookie-баннер

---

## 23. Открытые вопросы к владельцу

1. Название бренда и домен (`.ua` / `.com.ua`)? Есть ли старый сайт (нужны 301-редиректы)?
2. Своя обжарка или перепродажа других обжарщиков (нужна ли сущность «Обжарщик/бренд»)?
3. Объём каталога на старте (10 / 50 / 300+ SKU)? Нужен ли опт/HoReCa сразу?
4. Форма бизнеса (ФОП группа / ТОВ) и решение по ПРРО (LiqPay или Checkbox)?
5. Наложенный платёж — на старте нет, возможно позже (тогда: лимит суммы, «Контроль оплати», договор с НП).
6. ~~Порог бесплатной доставки~~ — решено: доставка платная (платит получатель), минимальная сумма заказа 1000 ₴.
7. Есть ли точка самовывоза / кофейня (LocalBusiness, Google Business Profile)?
8. Кто пишет и вычитывает тексты на UA и RU?
9. Хостинг: Laravel Cloud или VPS + Forge?
10. SMS/Viber-провайдер (TurboSMS / AlphaSMS) и email-провайдер?
11. Сыры и сливочное масло: как отправлять летом (термопакет, хладоэлементы, только отделения, пауза продаж в жару)? Кто импортёр продуктов — указывается в карточке товара.
