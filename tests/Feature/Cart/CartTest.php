<?php

use App\Enums\Availability;
use App\Enums\Locale;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\GrindOption;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A 250 g pack of a product sold in both languages.
 *
 * @param  array<string, mixed>  $variant
 * @param  array<string, mixed>  $product
 */
function sellablePack(int $price = 42000, array $variant = [], array $product = []): ProductVariant
{
    return Product::factory()->withRussian()->withVariant($price, $variant)->create($product)->variants->sole();
}

/**
 * A guest cart holding the given packs (variant id => quantity), sent with
 * the following requests through its cookie.
 *
 * @param  array<int, int>  $packs
 */
function guestCart(array $packs = []): Cart
{
    $cart = Cart::factory()->create();

    foreach ($packs as $variantId => $quantity) {
        CartItem::factory()->for($cart)->create(['product_variant_id' => $variantId, 'quantity' => $quantity]);
    }

    test()->withCookie('cart_token', $cart->token);

    return $cart;
}

test('a guest adds packs to a new cart kept by a cookie', function () {
    $variant = sellablePack(42000);

    $response = $this->from('/shop')->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2]);

    $cart = Cart::sole();
    $response->assertRedirect('/shop')->assertCookie('cart_token', $cart->token);

    $this->withCookie('cart_token', $cart->token)
        ->get('/shop')
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.count', 2)
            ->where('cart.lines.0.name', $variant->product->translation('name', Locale::Uk))
            ->where('cart.lines.0.size', '250 г')
            ->where('cart.lines.0.total', 84000)
            ->where('cart.subtotal', 84000));
});

test('a visitor without a cart gets an empty one and no cookie', function () {
    $this->get('/shop')
        ->assertCookieMissing('cart_token')
        ->assertInertia(fn (Assert $page) => $page->where('cart.count', 0)->where('cart.lines', []));

    expect(Cart::count())->toBe(0);
});

test('the same pack in the same grind adds up in one line', function () {
    $variant = sellablePack();
    [$espresso, $filter] = GrindOption::factory(2)->create();
    $variant->product->grindOptions()->attach([$espresso->id, $filter->id]);
    $cart = guestCart();

    $this->post('/cart/items', ['variant_id' => $variant->id, 'grind_option_id' => $espresso->id, 'quantity' => 1]);
    $this->post('/cart/items', ['variant_id' => $variant->id, 'grind_option_id' => $espresso->id, 'quantity' => 2]);
    $this->post('/cart/items', ['variant_id' => $variant->id, 'grind_option_id' => $filter->id, 'quantity' => 1]);

    expect($cart->items()->pluck('quantity', 'grind_option_id')->all())
        ->toBe([$espresso->id => 3, $filter->id => 1]);
});

test('coffee sold in grinds needs one of its own grinds', function () {
    $variant = sellablePack();
    $variant->product->grindOptions()->attach(GrindOption::factory()->create());
    $otherGrind = GrindOption::factory()->create();

    foreach ([null, $otherGrind->id] as $grindId) {
        $this->post('/cart/items', ['variant_id' => $variant->id, 'grind_option_id' => $grindId, 'quantity' => 1])
            ->assertSessionHasErrors(['grind_option_id' => 'Оберіть помел.']);
    }

    expect(CartItem::count())->toBe(0);
});

test('packs that cannot be sold are refused', function (array $variant, array $product, string $url, string $error) {
    $pack = Product::factory()->withVariant(42000, $variant)->create($product)->variants->sole();

    $this->post($url, ['variant_id' => $pack->id, 'quantity' => 1])
        ->assertSessionHasErrors(['variant_id' => $error]);

    expect(CartItem::count())->toBe(0);
})->with([
    'switched-off pack' => [['is_active' => false], [], '/cart/items', 'Цей товар зараз недоступний.'],
    'switched-off product' => [[], ['is_active' => false], '/cart/items', 'Цей товар зараз недоступний.'],
    'no Russian version, on the Russian site' => [[], [], '/ru/cart/items', 'Этот товар сейчас недоступен.'],
    'out of stock' => [['availability' => Availability::OutOfStock], [], '/cart/items', 'Цього товару немає в наявності.'],
    'roasted to order from a counted stock, sold out' => [['availability' => Availability::RoastToOrder, 'track_stock' => true, 'stock_qty' => 0], [], '/cart/items', 'Цього товару немає в наявності.'],
]);

test('a cart never holds more packs roasted to order than the counted stock', function () {
    $variant = sellablePack(variant: ['availability' => Availability::RoastToOrder, 'track_stock' => true, 'stock_qty' => 3]);
    $cart = guestCart();

    $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2]);
    $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2]);

    expect($cart->items()->sole()->quantity)->toBe(3);
});

test('packs beyond the counted stock go on order by themselves, and the cart shows what comes from the supplier', function () {
    $variant = ProductVariant::factory()->stocked(2)->for(Product::factory())->create(['price' => 42000]);
    $cart = guestCart();

    $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 5])->assertSessionHasNoErrors();

    expect($cart->items()->sole()->quantity)->toBe(5);
    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('cart.lines.0.quantity', 5)
        ->where('cart.lines.0.problem', null)
        ->where('cart.lines.0.onOrder', ['quantity' => 3, 'days' => ['min' => 3, 'max' => 6]])
        ->where('cart.total', 210000)
        ->where('cart.onOrder', ['quantity' => 3, 'days' => ['min' => 3, 'max' => 6], 'canShipInParts' => true]));
});

test('a line quantity is changed and the line removed', function () {
    $cart = guestCart([sellablePack()->id => 1]);
    $item = $cart->items()->sole();

    $this->patch("/cart/items/{$item->id}", ['quantity' => 4])->assertSessionHasNoErrors();
    expect($item->fresh()->quantity)->toBe(4);

    $this->delete("/cart/items/{$item->id}");
    expect($item->fresh())->toBeNull();
});

test('lines of another cart cannot be changed', function (string $method) {
    $foreign = CartItem::factory()->create(['quantity' => 2]);
    guestCart([sellablePack()->id => 1]);

    $this->{$method}("/cart/items/{$foreign->id}", ['quantity' => 5])->assertNotFound();

    expect($foreign->fresh()->quantity)->toBe(2);
})->with(['patch', 'delete']);

test('lines that cannot be bought are listed but not charged, and short stock cuts the quantity', function () {
    guestCart([
        sellablePack(42000)->id => 2,
        sellablePack(30000, ['is_active' => false])->id => 1,
        sellablePack(10000, ['availability' => Availability::RoastToOrder, 'track_stock' => true, 'stock_qty' => 1])->id => 3,
    ]);

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('cart.lines.0.problem', null)
        ->where('cart.lines.1.problem', 'unavailable')
        ->where('cart.lines.1.url', null)
        ->where('cart.lines.1.total', 0)
        ->where('cart.lines.2.problem', 'limited')
        ->where('cart.lines.2.quantity', 1)
        ->where('cart.lines.2.total', 10000)
        ->where('cart.count', 4)
        ->where('cart.subtotal', 94000));
});

test('on the Russian site a product without a Russian version is unavailable under its Ukrainian name', function () {
    $ukrainianOnly = Product::factory()->withVariant()->create(['name' => ['uk' => 'Шоколад чорний']]);
    guestCart([$ukrainianOnly->variants->sole()->id => 1]);

    $this->get('/ru/cart')->assertInertia(fn (Assert $page) => $page
        ->where('cart.lines.0.name', 'Шоколад чорний')
        ->where('cart.lines.0.problem', 'unavailable')
        ->where('cart.subtotal', 0));
});

test('checkout opens once the goods reach the minimum order', function (int $packs, int $remaining, bool $canCheckOut) {
    config(['shop.min_order_total' => 100000]);
    guestCart([sellablePack(42000)->id => $packs]);

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('cart.minOrder', ['total' => 100000, 'remaining' => $remaining])
        ->where('cart.canCheckOut', $canCheckOut));
})->with([
    'below the minimum' => [2, 16000, false],
    'above the minimum' => [3, 0, true],
]);

test('an empty cart cannot be checked out', function () {
    config(['shop.min_order_total' => 0]);
    guestCart();

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page->where('cart.canCheckOut', false));
});

test('signing in keeps the guest cart', function () {
    $user = User::factory()->create();
    $variant = sellablePack();
    $guest = guestCart([$variant->id => 2]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    expect($guest->fresh()->user_id)->toBe($user->id);
});

test('signing in adds the guest cart to the cart the user already had', function () {
    $user = User::factory()->create();
    [$shared, $guestOnly] = [sellablePack(), sellablePack()];
    $userCart = Cart::factory()->for($user)->create();
    CartItem::factory()->for($userCart)->create(['product_variant_id' => $shared->id, 'quantity' => 1]);
    $guest = guestCart([$shared->id => 2, $guestOnly->id => 1]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    expect($guest->fresh())->toBeNull()
        ->and($userCart->items()->pluck('quantity', 'product_variant_id')->all())
        ->toBe([$shared->id => 3, $guestOnly->id => 1]);
});

test('guest carts untouched for the cookie lifetime are pruned', function () {
    $abandoned = Cart::factory()->create(['updated_at' => now()->subDays(91)]);
    $recent = Cart::factory()->create(['updated_at' => now()->subDays(89)]);
    $users = Cart::factory()->for(User::factory())->create(['updated_at' => now()->subDays(91)]);

    $this->artisan('model:prune', ['--model' => [Cart::class]]);

    expect($abandoned->fresh())->toBeNull()
        ->and($recent->fresh())->not->toBeNull()
        ->and($users->fresh())->not->toBeNull();
});

test('the cart page is noindex and suggests goods bought together, then bestsellers', function () {
    $inCart = Product::factory()->withVariant()->featured()->create();
    $boughtTogether = Product::factory()->withVariant()->create();
    $bestseller = Product::factory()->withVariant()->featured()->create();
    $inCart->crossSellProducts()->attach($boughtTogether);
    // A signed-in buyer: the deferred-props reload of the test client sends no cookies.
    $user = User::factory()->create();
    CartItem::factory()->for(Cart::factory()->for($user))->create(['product_variant_id' => $inCart->variants->sole()->id]);

    $response = $this->actingAs($user)->get('/cart');

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/cart')
        ->missing('suggestions')
        ->loadDeferredProps(fn (Assert $reload) => $reload
            ->has('suggestions', 2)
            ->where('suggestions.0.id', $boughtTogether->id)
            ->where('suggestions.1.id', $bestseller->id)));

    expect(headTag($response, 'robots'))->toContain('noindex')
        ->and(headTag($response, 'title'))->toContain('Кошик');
});
