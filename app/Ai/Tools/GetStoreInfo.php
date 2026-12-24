<?php

namespace App\Ai\Tools;

use App\Enums\DeliveryMethod;
use App\Enums\Locale;
use App\Enums\PaymentMethod;
use App\Models\Page;
use App\Support\Chat\CatalogVocabulary;
use App\Support\Money;
use App\Support\Orders\BackorderTime;
use App\Support\Search\ProductDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Laravel\Ai\Tools\Request;

class GetStoreInfo extends ShopTool
{
    protected const int MAX_LENGTH = 6000;

    /**
     * @var Collection<int, Page>|null
     */
    protected ?Collection $pages = null;

    public function description(): string
    {
        return 'How the shop works: delivery, payment, minimum order, goods on order; with page, also the text of that page (returns, contacts, terms, privacy, about). '
            .'Where a page contradicts "rules", the rules are right.';
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        $titles = $this->pages()->mapWithKeys(fn (Page $page): array => [
            (string) $page->translation('slug', Locale::default()) => (string) $page->translation('title', Locale::default()),
        ])->all();

        return $titles === [] ? [] : [
            'page' => $schema->string()->enum(array_keys($titles))->description(CatalogVocabulary::list($titles)),
        ];
    }

    public function handle(Request $request): string
    {
        $locale = $this->turn->locale;
        $slug = (string) $request->string('page');
        $page = $this->pages()->first(fn (Page $page): bool => $page->translation('slug', Locale::default()) === $slug);

        return $this->answer(array_filter([
            'rules' => [
                'minimum_order' => Money::format((int) config('shop.min_order_total')),
                'delivery' => 'Nova Poshta, within Ukraine only: '.implode(', ', array_map(
                    fn (DeliveryMethod $method): string => match ($method) {
                        DeliveryMethod::Warehouse => 'branch',
                        DeliveryMethod::Postomat => 'parcel locker',
                        DeliveryMethod::Courier => 'courier to the door',
                    },
                    DeliveryMethod::cases(),
                )).'. The buyer pays the carrier; the cost is shown at checkout.',
                'payment' => array_map(fn (PaymentMethod $method): string => match ($method) {
                    PaymentMethod::Card => 'online by card, Apple Pay or Google Pay',
                    PaymentMethod::CashOnDelivery => 'cash on delivery',
                }, PaymentMethod::available()),
                'goods_on_order' => 'Brought from the supplier in '.implode('–', BackorderTime::days()).' days; a manager calls to confirm the price and availability.',
            ],
            'page' => $page === null || ! $page->hasVersionIn($locale) ? null : [
                'title' => $page->translation('title', $locale),
                'url' => $page->urlFor($locale),
                'text' => Str::limit(ProductDocument::plain($page->translation('body', $locale)), self::MAX_LENGTH),
            ],
        ]));
    }

    /**
     * @return Collection<int, Page>
     */
    protected function pages(): Collection
    {
        return $this->pages ??= Page::query()->where('is_published', true)->with('urls')->orderBy('id')->get();
    }
}
