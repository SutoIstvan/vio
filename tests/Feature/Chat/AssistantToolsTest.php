<?php

use App\Ai\Tools\AddToCart;
use App\Ai\Tools\ChangeCartLine;
use App\Ai\Tools\GetCart;
use App\Ai\Tools\GetProduct;
use App\Ai\Tools\GetStoreInfo;
use App\Ai\Tools\SearchProducts;
use App\Ai\Tools\ShopTool;
use App\Enums\Availability;
use App\Enums\Locale;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\GrindOption;
use App\Models\Page;
use App\Support\Chat\ChatTurn;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Tools\Request;

/**
 * @param  class-string<ShopTool>  $tool
 * @param  array<string, mixed>  $arguments
 * @return array<string, mixed>
 */
function useTool(string $tool, ChatTurn $turn, array $arguments = []): array
{
    return json_decode(app($tool, ['turn' => $turn])->handle(new Request($arguments)), true);
}

test('the search uses the characteristics the model chose and drops made-up ones', function () {
    $nut = describedProduct('Горіхова', ['flavor' => ['horikh' => 'Горіх']]);
    describedProduct('Ягідна', ['flavor' => ['yahody' => 'Ягоди']]);
    $turn = new ChatTurn(Locale::Uk);

    $result = useTool(SearchProducts::class, $turn, [
        'query' => 'кава',
        'category' => 'no-such-category',
        'characteristics' => ['flavor' => ['horikh', 'no-such-flavor'], 'species' => ['arabica']],
    ]);

    expect(array_column($result['products'], 'name'))->toBe(['Горіхова'])
        ->and($result['products'][0]['packs'][0])->toMatchArray(['size' => '250 г', 'price' => "420\u{00A0}₴", 'stock' => 'В наявності'])
        ->and($turn->takeProductIds())->toBe([$nut->id]);
});

test('the search offers the model only values the shop has', function () {
    describedProduct('Горіхова', ['flavor' => ['horikh' => 'Горіх']]);

    $schema = app(SearchProducts::class, ['turn' => new ChatTurn(Locale::Uk)])->schema(new JsonSchemaTypeFactory);

    expect($schema['characteristics']->toArray()['properties']['flavor']['items']['enum'])->toBe(['horikh']);
});

test('an empty search tells the model to relax the strict conditions', function () {
    describedProduct('Кава', price: 40000);

    expect(useTool(SearchProducts::class, new ChatTurn(Locale::Uk), ['query' => 'кава', 'price_max' => 100]))
        ->toMatchArray(['found' => 0])
        ->toHaveKey('hint');
});

test('a hidden product has no details', function () {
    $product = describedProduct('Вимкнена', attributes: ['is_active' => false]);

    expect(useTool(GetProduct::class, new ChatTurn(Locale::Uk), ['product_id' => $product->id]))->toHaveKey('error');
});

test('allergens reach the model with the product', function () {
    $product = describedProduct('Шоколад', attributes: ['allergens' => ['uk' => 'Містить <b>сою</b>.']]);

    expect(useTool(GetProduct::class, new ChatTurn(Locale::Uk), ['product_id' => $product->id])['allergens'])->toBe('Містить сою .');
});

test('adding to the cart asks the browser for it and saves nothing', function () {
    $variant = describedProduct('Сир', price: 34000)->variants->sole();
    $turn = new ChatTurn(Locale::Uk);

    $result = useTool(AddToCart::class, $turn, ['variant_id' => $variant->id, 'quantity' => 2]);

    expect($result)->toMatchArray(['added' => 'Сир, 250 г', 'quantity' => 2, 'price' => "680\u{00A0}₴"])
        ->and($turn->takeCartActions())->toBe([
            ['type' => 'add', 'variantId' => $variant->id, 'grindId' => null, 'quantity' => 2, 'label' => 'Сир, 250 г'],
        ])
        ->and(Cart::query()->count())->toBe(0);
});

test('coffee is not added until its grind is chosen', function () {
    $product = describedProduct('Кава');
    $grind = GrindOption::factory()->create(['name' => ['uk' => 'Під турку']]);
    $product->grindOptions()->attach($grind);
    $turn = new ChatTurn(Locale::Uk);
    $pack = ['variant_id' => $product->variants->sole()->id, 'quantity' => 1];

    expect(useTool(AddToCart::class, $turn, $pack)['grinds'])->toBe([['grind_id' => $grind->id, 'name' => 'Під турку']])
        ->and($turn->takeCartActions())->toBe([]);

    useTool(AddToCart::class, $turn, [...$pack, 'grind_id' => $grind->id]);

    expect($turn->takeCartActions()[0])->toMatchArray(['grindId' => $grind->id, 'label' => 'Кава, 250 г, Під турку']);
});

test('a sold out pack is refused with the shop\'s own message', function () {
    $variant = describedProduct('Сир')->variants->sole();
    $variant->update(['availability' => Availability::OutOfStock]);
    $turn = new ChatTurn(Locale::Uk);

    expect(fn () => useTool(AddToCart::class, $turn, ['variant_id' => $variant->id, 'quantity' => 1]))
        ->toThrow(ValidationException::class, __('storefront.cart.errors.out_of_stock'))
        ->and($turn->takeCartActions())->toBe([]);
});

test('the cart is shown with what is missing to the minimum order', function () {
    config(['shop.min_order_total' => 100000]);
    $variant = describedProduct('Сир', price: 34000)->variants->sole();
    $line = CartItem::factory()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);

    $result = useTool(GetCart::class, new ChatTurn(Locale::Uk, $line->cart));

    expect($result['lines'][0])->toMatchArray(['line_id' => $line->id, 'name' => 'Сир', 'quantity' => 2])
        ->and($result['missing_to_minimum_order'])->toBe("320\u{00A0}₴")
        ->and($result['can_check_out'])->toBeFalse();
});

test('a cart line is changed or removed only in the buyer\'s own cart', function () {
    $line = CartItem::factory()->create(['product_variant_id' => describedProduct('Сир')->variants->sole()->id]);
    $own = new ChatTurn(Locale::Uk, $line->cart);
    $other = new ChatTurn(Locale::Uk, Cart::factory()->create());

    useTool(ChangeCartLine::class, $own, ['line_id' => $line->id, 'quantity' => 3]);
    useTool(ChangeCartLine::class, $own, ['line_id' => $line->id, 'quantity' => 0]);

    expect($own->takeCartActions())->toBe([
        ['type' => 'update', 'lineId' => $line->id, 'quantity' => 3, 'label' => 'Сир, 250 г'],
        ['type' => 'remove', 'lineId' => $line->id, 'label' => 'Сир, 250 г'],
    ])
        ->and(useTool(ChangeCartLine::class, $other, ['line_id' => $line->id, 'quantity' => 0]))->toHaveKey('error')
        ->and($other->takeCartActions())->toBe([])
        ->and($line->fresh()->quantity)->toBe(1);
});

test('shop rules come from the settings, with the text of a published page', function () {
    config(['shop.min_order_total' => 50000]);
    Page::factory()->create(['title' => ['uk' => 'Повернення'], 'slug' => ['uk' => 'povernennia'], 'body' => ['uk' => '<p>14 днів</p>']]);

    $result = useTool(GetStoreInfo::class, new ChatTurn(Locale::Uk), ['page' => 'povernennia']);

    expect($result['rules']['minimum_order'])->toBe("500\u{00A0}₴")
        ->and($result['rules']['payment'])->toBe(['online by card, Apple Pay or Google Pay'])
        ->and($result['page'])->toBe(['title' => 'Повернення', 'url' => url('/povernennia'), 'text' => '14 днів']);
});
