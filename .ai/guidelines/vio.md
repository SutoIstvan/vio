# Vio — coffee e-shop for Ukraine (project rules)

The master plan is `docs/PLAN.md`. Read the relevant section before building a feature.

## Languages (business-critical)

- Ukrainian (`uk`) is the default locale and lives at the site root; Russian (`ru`) lives under `/ru`. Both exist for Google SEO — about half of Ukrainian searches are in Russian.
- The locale comes from the URL only (`App\Http\Middleware\SetLocale`, `App\Enums\Locale`). Never redirect by IP, cookies or `Accept-Language`.
- By law the Ukrainian version must be complete: never ship content that exists only in Russian.
- Every user-facing string is translated. Storefront UI strings live in `lang/{uk,ru}/storefront.php` with identical keys (a test enforces parity). Use `useTrans()` in React (`t('storefront.cart.title')`, `tc(key, count)`) and `__()` / `trans_choice()` in PHP.
- Plural strings always have three forms: `:count товар|:count товари|:count товарів` (uk), `:count товар|:count товара|:count товаров` (ru).
- The language switcher shows text ("UA / RU"), never flags.

## SEO

- Every indexable page needs its own title, meta description, H1, self canonical and hreflang (`uk-UA`, `ru-UA`, `x-default` → uk), rendered via Inertia SSR.
- Only one `<h1>` per page, and it belongs to the page content (the logo is not an H1).
- Cart, checkout, account and search pages are `noindex`: add the `noindex` route middleware.
- The `<head>` comes from `laravel/head` on the server (`@head` + `serverHead: true`). Set it in controllers with `Head::title()` / `description()` / `schema()`; never use Inertia's `<Head>` in React. `Head::defaults()` runs once at boot, so nothing locale-dependent goes there.
- hreflang and `og:locale` are rendered by `App\Support\Seo\HreflangTags` from `App\Support\Seo\AlternateUrls`. Named routes registered for both locales get alternates automatically; controllers of `urls`-table pages call `AlternateUrls::set($model->localizedUrls())`.

## Routes and URLs

- Storefront routes live in `routes/storefront.php`, registered twice: under `/ru` with `ru.*` names, and at the root with plain names for Ukrainian (`home`, `shop`). In React, wrap Wayfinder routes with `useLocalizedRoute()`: `localized(shop())`.
- Content addresses (pages; later categories, products) are not routes: models use `App\Models\Concerns\HasUrls` and are resolved by the fallback route (`ResolveUrlController`). Changing a slug keeps the old address as a 301. Check new slugs with `App\Support\Seo\UrlPaths` (reserved and taken paths).
- Canonical URL form: lowercase, no trailing slash (`RemoveTrailingSlash` middleware). Unknown addresses fall through to `redirects`, then a logged 404 (`not_found_logs`).
- Translatable models (spatie/laravel-translatable) never fall back to Ukrainian on Russian pages: read values with `getTranslation($key, $locale, false)` (see `Page::translation()`). Admin forms show both languages side by side (`title.uk`, `title.ru` fields in tabs).

## Money, phones, dates

- Money is stored as integer kopecks; display it with `formatMoney()` from `@/lib/format` ("1 250 ₴").
- Phones are stored in E.164 (`+380671234567`) and displayed with `formatPhone()`.
- The app timezone is `Europe/Kyiv`; dates are `CarbonImmutable`.

## Frontend

- Storefront pages use `StorefrontLayout` and the `.storefront-theme` tokens (`bg-background`, `bg-card`, `text-primary`, `font-serif` for headings, `vio-shadow`, `vio-transition`). Reuse `components/storefront/*` and `components/ui/*`; new pages must look like the existing storefront.
- The storefront is light-only; `dark:` variants do not apply inside `.storefront-theme`.
- Don't use `Intl.NumberFormat` for rendered output (SSR/browser ICU mismatches cause hydration errors) — use the helpers in `@/lib/format`.

## Admin

- The admin panel is Filament 5 at `/admin`. Access requires `users.is_admin` (not mass-assignable); grant it with `php artisan vio:admin {email}`.

## Local environment (Windows + Herd)

- PHP and Composer come from Herd: `"$USERPROFILE/.config/herd/bin/php.bat"` and `composer.bat`. In Git Bash, a `^` in arguments gets eaten by the `.bat` wrapper — use `~` constraints on the command line.
- Run PHPStan from `D:/Herd/vio` (uppercase drive letter); from `d:/` Larastan falsely reports `env()` calls inside `config/`.
