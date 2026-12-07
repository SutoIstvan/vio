<?php

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\PromoCode;
use App\Support\Money;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A guest cart with packs worth $subtotal kopecks (one line of 3 packs),
 * sent with the following requests through its cookie.
 */
function cartWorth(int $subtotal): Cart
{
    $variant = Product::factory()->withVariant(intdiv($subtotal, 3))->create()->variants->sole();
    $cart = Cart::factory()->create();
    CartItem::factory()->for($cart)->create(['product_variant_id' => $variant->id, 'quantity' => 3]);

    test()->withCookie('cart_token', $cart->token);

    return $cart;
}

test('a promo code is applied whatever its case and spacing, and lowers the total', function () {
    config(['shop.min_order_total' => 100000]);
    PromoCode::factory()->create(['code' => 'VIO10', 'value' => 10]);
    cartWorth(126000);

    $this->post('/cart/promo-code', ['code' => '  vio10 '])->assertSessionHasNoErrors();

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('cart.promo', ['code' => 'VIO10', 'error' => null])
        ->where('cart.subtotal', 126000)
        ->where('cart.discount', 12600)
        ->where('cart.total', 113400)
        ->where('cart.minOrder.remaining', 0));
});

test('the minimum order counts the goods after the discount', function () {
    config(['shop.min_order_total' => 100000]);
    $code = PromoCode::factory()->create(['value' => 10]);
    cartWorth(105000)->promoCode()->associate($code)->save();

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('cart.total', 94500)
        ->where('cart.minOrder.remaining', 5500)
        ->where('cart.canCheckOut', false));
});

test('a fixed discount never exceeds the goods', function () {
    $code = PromoCode::factory()->fixed(50000)->create();
    cartWorth(30000)->promoCode()->associate($code)->save();

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('cart.discount', 30000)
        ->where('cart.total', 0));
});

test('codes that do not apply are refused with the reason', function (array $attributes, string $error) {
    PromoCode::factory()->create(['code' => 'VIO10', ...$attributes]);
    $cart = cartWorth(90000);

    $this->post('/cart/promo-code', ['code' => 'VIO10'])->assertSessionHasErrors(['code' => $error]);

    expect($cart->fresh()->promo_code_id)->toBeNull();
})->with([
    'switched off' => [['is_active' => false], 'Такого промокоду немає або він не діє.'],
    'not started yet' => [['starts_at' => now()->addDay()], 'Такого промокоду немає або він не діє.'],
    'expired' => [['ends_at' => now()->subMinute()], 'Термін дії промокоду минув.'],
    'used up' => [['usage_limit' => 5, 'used_count' => 5], 'Цей промокод уже вичерпано.'],
    'goods below its minimum' => [['min_subtotal' => 100000], 'Промокод діє для замовлень від '.Money::format(100000).'.'],
]);

test('an unknown code is refused', function () {
    cartWorth(90000);

    $this->post('/cart/promo-code', ['code' => 'NOPE'])
        ->assertSessionHasErrors(['code' => 'Такого промокоду немає або він не діє.']);
});

test('a code stays in the cart but stops discounting when the goods drop below its minimum', function () {
    PromoCode::factory()->create(['code' => 'VIO10', 'min_subtotal' => 100000]);
    $cart = cartWorth(126000);
    $this->post('/cart/promo-code', ['code' => 'VIO10']);

    $this->patch("/cart/items/{$cart->items()->sole()->id}", ['quantity' => 1]);

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('cart.promo', ['code' => 'VIO10', 'error' => 'Промокод діє для замовлень від '.Money::format(100000).'.'])
        ->where('cart.discount', 0));
});

test('a promo code is removed from the cart', function () {
    $cart = cartWorth(126000);
    $cart->promoCode()->associate(PromoCode::factory()->create())->save();

    $this->delete('/cart/promo-code');

    expect($cart->fresh()->promo_code_id)->toBeNull();
});
