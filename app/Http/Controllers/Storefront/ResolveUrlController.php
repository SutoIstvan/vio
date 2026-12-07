<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Contracts\Addressable;
use App\Models\FilterLanding;
use App\Models\NotFoundLog;
use App\Models\Page;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Url;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Response;

use function Illuminate\Support\defer;

/**
 * The route fallback: every GET request no route has matched lands here.
 *
 * 1. `urls` table → the page, category, landing or product, or a 301 from an old or
 *    non-lowercase address to the live one;
 * 2. `redirects` table → the manual redirect;
 * 3. otherwise a 404, recorded in `not_found_logs`.
 */
class ResolveUrlController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $locale = Locale::fromPath($request->path());
        $path = $locale->stripPrefix(rawurldecode($request->path()));

        $url = $this->findUrl($locale, $path);

        if ($url !== null) {
            return $url->is_primary && $url->path === $path && $request->path() === Str::lower($request->path())
                ? $this->show($url, $request)
                : $this->redirectToLiveUrl($url, $request);
        }

        if (($redirect = Redirect::findForPath($request->path())) !== null) {
            defer(fn () => $redirect->recordHit());

            return redirect()->to($redirect->targetUrl($request->getQueryString()), $redirect->status_code->value);
        }

        $this->recordNotFound($request);

        abort(404);
    }

    protected function findUrl(Locale $locale, string $path): ?Url
    {
        return Url::query()
            ->with('urlable')
            ->where('locale', $locale)
            ->whereIn('path', array_unique([$path, Str::lower($path)]))
            ->orderByDesc('is_primary')
            ->first();
    }

    protected function show(Url $url, Request $request): Response|RedirectResponse
    {
        $model = $url->urlable;

        return match (true) {
            $model instanceof Page => app(PageController::class)->show($model),
            $model instanceof Category => app(CatalogController::class)->category($model, $request),
            $model instanceof FilterLanding => app(CatalogController::class)->landing($model, $request),
            $model instanceof Product => app(ProductController::class)->show($model),
            default => abort(404),
        };
    }

    /**
     * One 301 straight to the live address — no redirect chains. When the
     * language version is gone, the visitor lands on the Ukrainian one.
     */
    protected function redirectToLiveUrl(Url $url, Request $request): RedirectResponse
    {
        $model = $url->urlable;

        $target = $model instanceof Addressable
            ? $model->urlFor($url->locale) ?? $model->urlFor(Locale::default())
            : null;

        if ($target === null) {
            $this->recordNotFound($request);

            abort(404);
        }

        $query = $request->getQueryString();

        return redirect()->to($query === null ? $target : $target.'?'.$query, 301);
    }

    protected function recordNotFound(Request $request): void
    {
        $path = $request->path();
        $referer = $request->headers->get('referer');

        defer(fn () => NotFoundLog::record($path, $referer))->always();
    }
}
