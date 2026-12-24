<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\ChatVisitor;
use App\Models\FilterLanding;
use App\Models\Page;
use App\Models\Product;
use App\Support\NovaPoshta\NovaPoshtaClient;
use App\Support\Seo\AlternateUrls;
use App\Support\Seo\HreflangTags;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Head\Enums\OgType;
use Laravel\Head\Enums\TwitterCard;
use Laravel\Head\ErrorPages;
use Laravel\Head\Facades\Head;
use Laravel\Head\HeadBuilder;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(AlternateUrls::class);
        $this->app->bind(NovaPoshtaClient::class, fn (): NovaPoshtaClient => NovaPoshtaClient::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureHead();
        $this->configureRateLimits();

        // Short, rename-proof type names in polymorphic columns (urls.urlable_type).
        Relation::morphMap([
            'page' => Page::class,
            'category' => Category::class,
            'filter_landing' => FilterLanding::class,
            'product' => Product::class,
            'chat_visitor' => ChatVisitor::class,
        ]);
    }

    /**
     * Messages to the shop assistant: per visitor, and per address so that
     * dropping the cookie doesn't help.
     */
    protected function configureRateLimits(): void
    {
        RateLimiter::for('chat', function (Request $request): array {
            $cookie = $request->cookie((string) config('chat.visitor.cookie'));
            $visitor = is_string($cookie) && $cookie !== '' ? $cookie : (string) $request->ip();

            return [
                Limit::perMinute((int) config('chat.limits.messages_per_minute'))->by("minute:{$visitor}"),
                Limit::perDay((int) config('chat.limits.messages_per_day'))->by("day:{$visitor}"),
                Limit::perDay((int) config('chat.limits.messages_per_ip_per_day'))->by("address:{$request->ip()}"),
            ];
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        URL::forceHttps(app()->isProduction());

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Site-wide <head> defaults (laravel/head). They are evaluated once at
     * boot, so nothing here may depend on the request locale: titles and
     * descriptions are set per page, og:locale and hreflang by HreflangTags.
     */
    protected function configureHead(): void
    {
        $siteName = (string) config('app.name');

        Head::defaults(fn (HeadBuilder $head) => $head
            ->title($siteName, suffix: " | {$siteName}")
            ->canonical(forceHttps: app()->isProduction())
            ->robots('index, follow, max-image-preview:large')
            ->og(type: OgType::Website, siteName: $siteName)
            ->twitter(card: TwitterCard::Summary)
            ->themeColor('#F7F4EF'));

        Head::errors(fn (ErrorPages $errors) => $errors->defaults(robots: 'noindex, follow'));

        Head::extend(HreflangTags::class);
    }
}
