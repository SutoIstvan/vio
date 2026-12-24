<?php

use App\Enums\Availability;
use App\Enums\Locale;
use App\Models\Category;
use App\Support\Search\FoundProduct;
use App\Support\Search\ProductFinder;
use App\Support\Search\ProductWishes;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Prompts\EmbeddingsPrompt;

/**
 * @return list<string> Names of the found products, the best first.
 */
function findNames(ProductWishes $wishes, Locale $locale = Locale::Uk): array
{
    return array_map(
        fn (FoundProduct $found): string => (string) $found->product->translation('name', $locale),
        app(ProductFinder::class)->find($wishes, $locale),
    );
}

test('products with more of the wished characteristics come first and name what they lack', function () {
    describedProduct('Тільки турка', ['brew_method' => ['turka' => 'Турка']]);
    describedProduct('Горіх для турки', ['flavor' => ['horikh' => 'Горіх'], 'brew_method' => ['turka' => 'Турка']]);
    describedProduct('Ягоди для фільтра', ['flavor' => ['yahody' => 'Ягоди'], 'brew_method' => ['filtr' => 'Фільтр']]);

    $found = app(ProductFinder::class)->find(
        new ProductWishes(characteristics: ['flavor' => ['horikh'], 'brew_method' => ['turka']]),
        Locale::Uk,
    );

    expect(array_map(fn (FoundProduct $item): array => [$item->product->name, $item->missing], $found))
        ->toBe([['Горіх для турки', []], ['Тільки турка', ['flavor']]]);
});

test('the nearest products are found when none has a wished characteristic', function () {
    describedProduct('Ягоди', ['flavor' => ['yahody' => 'Ягоди']]);

    $found = app(ProductFinder::class)->find(new ProductWishes(characteristics: ['flavor' => ['horikh']]), Locale::Uk);

    expect($found)->toHaveCount(1)
        ->and($found[0]->missing)->toBe(['flavor']);
});

test('coffee is matched by the ends of its taste scales', function () {
    describedProduct('Кисла', attributes: ['acidity' => 5]);
    describedProduct('Посередині', attributes: ['acidity' => 3]);
    describedProduct('Некисла', attributes: ['acidity' => 1]);
    describedProduct('Без профілю');

    expect(findNames(new ProductWishes(taste: ['acidity' => 'low'])))->toBe(['Некисла', 'Посередині']);
});

test('the price of a pack is a strict condition', function () {
    describedProduct('Дешева', price: 20000);
    describedProduct('Середня', price: 40000);
    describedProduct('Дорога', price: 60000);

    expect(findNames(new ProductWishes(priceFrom: 30000, priceTo: 50000)))->toBe(['Середня']);
});

test('goods to wait for are left out when the buyer needs them now', function () {
    describedProduct('На полиці');
    describedProduct('Від постачальника')->variants()->update(['availability' => Availability::OnOrder]);

    expect(findNames(new ProductWishes(availableNow: true)))->toBe(['На полиці']);
});

test('a category includes its subcategories and nothing else', function () {
    $coffee = Category::factory()->create();
    $blends = Category::factory()->create(['parent_id' => $coffee->id]);

    describedProduct('Бленд')->categories()->attach($blends);
    describedProduct('Сир')->categories()->attach(Category::factory()->create());

    expect(findNames(new ProductWishes(categoryId: $coffee->id)))->toBe(['Бленд']);
});

test('products the visitor may not see are never found', function () {
    describedProduct('Видима');
    describedProduct('Вимкнена', attributes: ['is_active' => false]);
    describedProduct('Лише українською', attributes: ['name' => ['uk' => 'Лише українською'], 'slug' => ['uk' => 'lyshe-ukrainskoiu']]);

    expect(findNames(new ProductWishes, Locale::Ru))->toBe(['Видима']);
});

test('sold out products come last', function () {
    describedProduct('Продана', attributes: ['is_featured' => true])->variants()->update(['availability' => Availability::OutOfStock]);
    describedProduct('Є в наявності');

    expect(findNames(new ProductWishes))->toBe(['Є в наявності', 'Продана']);
});

test('the cheapest is looked for among the best matches only', function () {
    $nut = ['flavor' => ['horikh' => 'Горіх']];
    describedProduct('Дорогий горіх', $nut, price: 50000);
    describedProduct('Дешевий горіх', $nut, price: 30000);
    describedProduct('Дешева карамель', ['flavor' => ['karamel' => 'Карамель']], price: 10000);

    expect(findNames(new ProductWishes(characteristics: ['flavor' => ['horikh']], sort: ProductWishes::CHEAPEST_FIRST)))
        ->toBe(['Дешевий горіх', 'Дорогий горіх']);
});

test('words of either language are looked for in descriptions', function () {
    describedProduct('Рис');
    describedProduct('Олія', attributes: ['description' => ['uk' => '<p>Для салатів</p>', 'ru' => '<p>Для заправки</p>']]);

    expect(findNames(new ProductWishes('заправка для салата')))->toBe(['Олія', 'Рис']);
});

describe('with vectors', function () {
    beforeEach(function () {
        config(['chat.vectors.enabled' => true, 'chat.vectors.dimensions' => 2]);
        Http::preventStrayRequests();
    });

    test('products closer in meaning to the request come first', function () {
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_map(fn (string $text): array => match (true) {
            str_contains($text, 'Плед') => [0.0, 3.0],
            str_contains($text, 'Какао') => [2.0, 1.0],
            default => [5.0, 0.0],
        }, $prompt->inputs));

        describedProduct('Плед');
        describedProduct('Какао');

        expect(findNames(new ProductWishes('щось тепле випити')))->toBe(['Какао', 'Плед']);
    });

    test('the search goes on by words and leaves the provider alone for a while after a failure', function () {
        Embeddings::fake();
        describedProduct('Рис');
        describedProduct('Сир');

        Exceptions::fake();
        $requests = 0;
        Embeddings::fake(function () use (&$requests): never {
            $requests++;

            throw RateLimitedException::forProvider('voyageai');
        });

        expect(findNames(new ProductWishes('сир')))->toBe(['Сир', 'Рис'])
            ->and(findNames(new ProductWishes('рис')))->toBe(['Рис', 'Сир'])
            ->and($requests)->toBe(1);

        Exceptions::assertReported(RateLimitedException::class);

        $this->travel(61)->seconds();
        findNames(new ProductWishes('рис'));

        expect($requests)->toBe(2);
    });
});
