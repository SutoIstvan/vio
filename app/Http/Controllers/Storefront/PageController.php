<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Seo\AlternateUrls;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;

class PageController extends Controller
{
    public function __construct(protected AlternateUrls $alternates) {}

    /**
     * Reached through ResolveUrlController, never through a route of its own.
     */
    public function show(Page $page): Response
    {
        $locale = Locale::current();

        abort_unless($page->isPublishedIn($locale), 404);

        $title = (string) $page->translation('title', $locale);
        $body = RichContentRenderer::make($page->translation('body', $locale));
        $homeLabel = __('storefront.breadcrumbs.home');

        $this->alternates->set($page->localizedUrls());

        Head::title($page->translation('meta_title', $locale) ?? $title)
            ->description($page->translation('meta_description', $locale) ?? Str::limit(Str::squish($body->toText()), 160))
            ->schema(Schema::breadcrumbs()->items([
                $homeLabel => $locale->url(),
                $title => (string) $page->urlFor($locale),
            ]));

        return Inertia::render('storefront/page', [
            'page' => [
                'title' => $title,
                'body' => $body->toHtml(),
            ],
            'breadcrumbs' => [
                ['label' => $homeLabel, 'href' => $locale->path()],
                ['label' => $title, 'href' => null],
            ],
        ]);
    }
}
