<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $locale = Locale::current();

        Head::title(__('seo.home.title'), exact: true)
            ->description(__('seo.home.description'))
            ->schema(Schema::organization()
                ->name(config('app.name'))
                ->url(Locale::default()->url())
                ->logo(asset('apple-touch-icon.png')))
            ->schema(Schema::webSite()
                ->name(config('app.name'))
                ->url($locale->url())
                ->set('inLanguage', $locale->hreflang()));

        return Inertia::render('storefront/home');
    }
}
