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
- Cart, checkout, account and search pages are `noindex`.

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
