<?php

use App\Enums\DeliveryMethod;
use App\Enums\Locale;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\GrindOption;
use App\Models\NpWarehouse;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['shop.min_order_total' => 100000]);
});

/**
 * A pack of coffee sold in both languages.
 *
 * @param  array<string, mixed>  $variant
 */
function coffeePack(int $price = 42000, array $variant = []): ProductVariant
{
    return Product::factory()->withRussian()->withVariant($price, $variant)->create([
        'name' => ['uk' => 'Ефіопія Іргачеффе', 'ru' => 'Эфиопия Иргачеффе'],
    ])->variants->sole();
}

/**
 * A guest cart sent with the following requests through its cookie.
 */
function checkoutCart(ProductVariant $variant, int $quantity = 3, ?GrindOption $grind = null): Cart
{
    $cart = Cart::factory()->create();
    CartItem::factory()->for($cart)->create([
        'product_variant_id' => $variant->id,
        'grind_option_id' => $grind?->id,
        'quantity' => $quantity,
    ]);

    test()->withCookie('cart_token', $cart->token);

    return $cart;
}

/**
 * A valid checkout form for goods worth $total, delivered to branch №12
 * in Kyiv (unless $overrides choose another point).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function checkoutForm(int $total = 126000, array $overrides = []): array
{
    $branch = NpWarehouse::query()->where('number', '12')->first() ?? NpWarehouse::factory()->create();

    return [
        'phone' => '067 123 45 67',
        'first_name' => 'Олена',
        'last_name' => 'Коваленко',
        'email' => 'olena@example.com',
        'delivery_method' => DeliveryMethod::Warehouse->value,
        'city_ref' => $branch->city_ref,
        'warehouse_ref' => $branch->ref,
        'payment_method' => 'card',
        'do_not_call' => false,
        'total' => $total,
        'idempotency_key' => (string) Str::uuid(),
        ...$overrides,
    ];
}

test('checkout opens only for a cart that reaches the minimum order', function () {
    checkoutCart(coffeePack(42000), 2);

    $this->get('/checkout')->assertRedirect('/cart');
});

test('a visitor without a cart is sent to the cart', function () {
    $this->get('/ru/checkout')->assertRedirect('/ru/cart');
});

test('the checkout page is noindex and links the offer and privacy policy', function () {
    Page::factory()->withRussian()->create(['slug' => ['uk' => 'publichna-oferta', 'ru' => 'publichnaya-oferta']]);
    checkoutCart(coffeePack());

    $response = $this->get('/ru/checkout');

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/checkout')
        ->where('paymentMethods', ['card'])
        ->where('legal', ['offer' => url('ru/publichnaya-oferta'), 'privacy' => null]));

    expect(headTag($response, 'robots'))->toContain('noindex');
});

test('placing an order copies the cart, writes off stock, counts the promo code and empties the cart', function () {
    $variant = coffeePack(42000, ['sku' => 'ETH-250', 'track_stock' => true, 'stock_qty' => 10]);
    $grind = GrindOption::factory()->create(['name' => ['uk' => 'Під еспресо', 'ru' => 'Под эспрессо']]);
    $variant->product->grindOptions()->attach($grind);
    $promo = PromoCode::factory()->create(['code' => 'VIO10', 'value' => 10]);
    $cart = checkoutCart($variant, 3, $grind);
    $cart->promoCode()->associate($promo)->save();

    $response = $this->post('/checkout', checkoutForm(113400, ['middle_name' => 'Петрівна', 'do_not_call' => true]));

    $order = Order::sole();
    $response->assertRedirect("/checkout/thank-you/{$order->uuid}");

    expect($order)
        ->number->toBe(Order::NUMBER_OFFSET + $order->id)
        ->status->toBe(OrderStatus::AwaitingPayment)
        ->payment_status->toBe(PaymentStatus::Pending)
        ->locale->toBe(Locale::Uk)
        ->phone->toBe('+380671234567')
        ->customerName()->toBe('Коваленко Олена Петрівна')
        ->deliveryAddress()->toBe('Київ, Відділення №12: вул. Хрещатик, 22')
        ->np_city_ref->toBe(NpWarehouse::sole()->city_ref)
        ->np_warehouse_ref->toBe(NpWarehouse::sole()->ref)
        ->do_not_call->toBeTrue()
        ->subtotal->toBe(126000)
        ->discount_total->toBe(12600)
        ->total->toBe(113400)
        ->promo_code->toBe('VIO10');

    $item = $order->items->sole();
    expect($item->getTranslations('product_name'))->toBe(['uk' => 'Ефіопія Іргачеффе', 'ru' => 'Эфиопия Иргачеффе'])
        ->and($item->getTranslations('grind_name'))->toBe(['uk' => 'Під еспресо', 'ru' => 'Под эспрессо'])
        ->and($item->only(['sku', 'size_label', 'unit_price', 'quantity', 'total']))
        ->toBe(['sku' => 'ETH-250', 'size_label' => '250 г', 'unit_price' => 42000, 'quantity' => 3, 'total' => 126000])
        ->and($variant->fresh()->stock_qty)->toBe(7)
        ->and($promo->fresh()->used_count)->toBe(1)
        ->and($cart->fresh())->toBeNull()
        ->and($order->statusChanges->sole()->only(['from_status', 'to_status']))
        ->toBe(['from_status' => null, 'to_status' => OrderStatus::AwaitingPayment]);
});

/**
 * A cart of 2 packs in stock (840 ₴) and 3 packs of olive oil with 1 left
 * on the shelf (900 ₴): the other 2 go on order.
 *
 * @return array{0: ProductVariant, 1: ProductVariant, 2: Cart}
 */
function cartWithGoodsOnOrder(): array
{
    $inStock = coffeePack(42000, ['sku' => 'ETH-250', 'track_stock' => true, 'stock_qty' => 10]);
    $onOrder = ProductVariant::factory()
        ->stocked(1)
        ->for(Product::factory()->withRussian())
        ->create(['sku' => 'OIL-500', 'price' => 30000]);
    $cart = checkoutCart($inStock, 2);
    CartItem::factory()->for($cart)->create(['product_variant_id' => $onOrder->id, 'quantity' => 3]);

    return [$inStock, $onOrder, $cart];
}

test('goods on order wait for the supplier in one order with the goods in stock, and the manager calls', function () {
    [$inStock, $onOrder] = cartWithGoodsOnOrder();

    $response = $this->post('/checkout', checkoutForm(174000, ['quantity_on_order' => 2, 'do_not_call' => true]));

    $order = Order::sole();
    $response->assertRedirect("/checkout/thank-you/{$order->uuid}");
    expect($order)
        ->status->toBe(OrderStatus::AwaitingStock)
        ->backorder_days->toBe(6)
        ->do_not_call->toBeFalse()
        ->subtotal->toBe(174000)
        ->total->toBe(174000)
        ->and($order->items->map->only(['sku', 'quantity', 'is_backorder', 'total'])->all())->toBe([
            ['sku' => 'ETH-250', 'quantity' => 2, 'is_backorder' => false, 'total' => 84000],
            ['sku' => 'OIL-500', 'quantity' => 1, 'is_backorder' => false, 'total' => 30000],
            ['sku' => 'OIL-500', 'quantity' => 2, 'is_backorder' => true, 'total' => 60000],
        ])
        ->and($inStock->fresh()->stock_qty)->toBe(8)
        // Below zero: two packs are owed to the buyer.
        ->and($onOrder->fresh()->stock_qty)->toBe(-2);
});

test('the buyer has the goods in stock sent at once and the goods on order placed as a second order', function () {
    [, , $cart] = cartWithGoodsOnOrder();
    $promo = PromoCode::factory()->create(['code' => 'VIO10', 'value' => 10]);
    $cart->promoCode()->associate($promo)->save();

    $response = $this->post('/checkout', checkoutForm(156600, ['quantity_on_order' => 2, 'ship_in_parts' => true]));

    $first = Order::query()->whereNull('parent_id')->sole();
    $second = Order::query()->whereNotNull('parent_id')->sole();
    $response->assertRedirect("/checkout/thank-you/{$first->uuid}");
    expect($first)
        ->status->toBe(OrderStatus::AwaitingPayment)
        ->backorder_days->toBeNull()
        ->subtotal->toBe(114000)
        ->discount_total->toBe(11400)
        ->total->toBe(102600)
        ->promo_code_id->toBe($promo->id)
        ->and($first->items->map->only(['sku', 'quantity', 'is_backorder'])->all())->toBe([
            ['sku' => 'ETH-250', 'quantity' => 2, 'is_backorder' => false],
            ['sku' => 'OIL-500', 'quantity' => 1, 'is_backorder' => false],
        ]);
    expect($second)
        ->parent_id->toBe($first->id)
        ->status->toBe(OrderStatus::AwaitingStock)
        ->backorder_days->toBe(6)
        ->subtotal->toBe(60000)
        ->discount_total->toBe(6000)
        ->total->toBe(54000)
        ->promo_code->toBe('VIO10')
        ->promo_code_id->toBeNull()
        ->and($second->items->map->only(['sku', 'quantity', 'is_backorder'])->all())->toBe([
            ['sku' => 'OIL-500', 'quantity' => 2, 'is_backorder' => true],
        ]);
    expect($promo->fresh()->used_count)->toBe(1);
});

test('the thank-you page shows the goods on order sent later as a second order', function () {
    cartWithGoodsOnOrder();
    $this->post('/checkout', checkoutForm(174000, ['quantity_on_order' => 2, 'ship_in_parts' => true]));
    $first = Order::query()->whereNull('parent_id')->sole();
    $second = Order::query()->whereNotNull('parent_id')->sole();

    $response = $this->get("/checkout/thank-you/{$first->uuid}");

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('order.onOrderDays', null)
        ->has('order.lines', 2)
        ->where('order.parts.0.number', $second->number)
        ->where('order.parts.0.status', 'awaiting_stock')
        ->where('order.parts.0.onOrderDays', ['min' => 3, 'max' => 6])
        ->where('order.parts.0.lines.0.onOrder', true)
        ->where('order.parts.0.total', 60000));
});

test('the order is refused when goods went on order after the page was shown', function () {
    $variant = ProductVariant::factory()->stocked(3)->for(Product::factory()->withRussian())->create(['price' => 42000]);
    $cart = checkoutCart($variant);
    $variant->update(['stock_qty' => 1]);

    $this->post('/checkout', checkoutForm(126000))
        ->assertSessionHasErrors(['cart' => 'Кошик змінився: перевірте ціни й наявність і підтвердьте замовлення ще раз.']);

    expect(Order::count())->toBe(0)
        ->and($cart->fresh())->not->toBeNull();
});

test('a courier order keeps the street address and no branch', function () {
    checkoutCart(coffeePack());
    $streetRef = (string) Str::uuid();

    $this->post('/checkout', checkoutForm(overrides: [
        'delivery_method' => DeliveryMethod::Courier->value,
        'street_ref' => $streetRef,
        'street' => 'вул. Хрещатик',
        'house' => '22',
        'flat' => '5',
    ]));

    expect(Order::sole())
        ->np_warehouse_ref->toBeNull()
        ->np_warehouse_name->toBeNull()
        ->np_street_ref->toBe($streetRef)
        ->deliveryAddress()->toBe('Київ, вул. Хрещатик, 22, кв. 5');
});

test('an order from the Russian page keeps the place names in Russian', function () {
    checkoutCart(coffeePack());

    $this->post('/ru/checkout', checkoutForm())->assertSessionHasNoErrors();

    expect(Order::sole()->deliveryAddress())->toBe('Киев, Отделение №12: ул. Крещатик, 22');
});

test('the pickup point must be of the chosen city and kind', function (Closure $point) {
    checkoutCart(coffeePack());
    $kyiv = NpWarehouse::factory()->create();

    $this->post('/checkout', checkoutForm(overrides: [
        'city_ref' => $kyiv->city_ref,
        'warehouse_ref' => $point($kyiv)->ref,
    ]))->assertSessionHasErrors(['warehouse_ref' => 'Оберіть відділення або поштомат зі списку.']);

    expect(Order::count())->toBe(0);
})->with([
    'a branch of another city' => [fn () => NpWarehouse::factory()->number('7')->create()],
    'a parcel locker for branch delivery' => [fn (NpWarehouse $kyiv) => NpWarehouse::factory()->postomat()->create(['city_ref' => $kyiv->city_ref])],
    'a closed branch' => [fn (NpWarehouse $kyiv) => NpWarehouse::factory()->number('7')->create(['city_ref' => $kyiv->city_ref, 'is_active' => false])],
]);

test('the checkout form is validated', function (array $overrides, string $field, ?string $message) {
    checkoutCart(coffeePack());

    $response = $this->post('/checkout', checkoutForm(overrides: $overrides));

    $response->assertSessionHasErrors($message === null ? [$field] : [$field => $message]);
    expect(Order::count())->toBe(0);
})->with([
    'foreign phone' => [['phone' => '+48 601 234 567'], 'phone', 'Вкажіть український номер, наприклад +38 (067) 123-45-67.'],
    'latin name' => [['first_name' => 'Olena'], 'first_name', 'Кирилицею, як у документі: так Нова пошта видасть посилку.'],
    'no city' => [['city_ref' => ''], 'city_ref', 'Оберіть місто зі списку.'],
    'a city typed by hand' => [['city_ref' => 'Київ'], 'city_ref', 'Оберіть місто зі списку.'],
    'no branch' => [['warehouse_ref' => ''], 'warehouse_ref', 'Оберіть відділення або поштомат зі списку.'],
    'courier without a street' => [['delivery_method' => 'np_courier', 'house' => '1'], 'street', null],
    'cash on delivery, not offered yet' => [['payment_method' => 'cod'], 'payment_method', null],
    'honeypot filled' => [['website' => 'https://spam.example'], 'website', null],
]);

test('the order is refused when the cart changed after the page was shown', function (Closure $change) {
    $variant = coffeePack();
    $promo = PromoCode::factory()->create(['value' => 10, 'usage_limit' => 1]);
    $cart = checkoutCart($variant);
    $cart->promoCode()->associate($promo)->save();

    $change($variant, $promo);

    $this->post('/checkout', checkoutForm(113400))
        ->assertSessionHasErrors(['cart' => 'Кошик змінився: перевірте ціни й наявність і підтвердьте замовлення ще раз.']);

    expect(Order::count())->toBe(0)
        ->and($cart->fresh())->not->toBeNull();
})->with([
    'price raised' => [fn (ProductVariant $variant) => $variant->update(['price' => 45000])],
    'pack switched off' => [fn (ProductVariant $variant) => $variant->update(['is_active' => false])],
    'promo code used up' => [fn (ProductVariant $variant, PromoCode $promo) => $promo->increment('used_count')],
]);

test('the minimum order is checked again when the order is placed', function () {
    checkoutCart(coffeePack(42000), 2);

    $this->post('/checkout', checkoutForm(84000))->assertSessionHasErrors('cart');

    expect(Order::count())->toBe(0);
});

test('submitting the same form twice places one order', function () {
    checkoutCart(coffeePack());
    $form = checkoutForm();

    $first = $this->post('/checkout', $form);
    $second = $this->post('/checkout', $form);

    $uuid = Order::sole()->uuid;
    $first->assertRedirect("/checkout/thank-you/{$uuid}");
    $second->assertRedirect("/checkout/thank-you/{$uuid}");
});

test('the thank-you page shows the order to the browser that placed it', function () {
    checkoutCart(coffeePack());
    $this->post('/ru/checkout', checkoutForm());
    $order = Order::sole();

    $this->get("/ru/checkout/thank-you/{$order->uuid}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/order-confirmation')
            ->where('order.number', $order->number)
            ->where('order.status', 'awaiting_payment')
            ->where('order.lines.0.name', 'Эфиопия Иргачеффе')
            ->where('order.total', 126000));

    expect($order->locale)->toBe(Locale::Ru);
});

test('nobody else can open the thank-you page of an order', function () {
    $order = Order::factory()->create();

    $this->get("/checkout/thank-you/{$order->uuid}")->assertNotFound();
});

test('a signed-in buyer\'s order is theirs and can be opened from any browser', function () {
    $user = User::factory()->create();
    $cart = Cart::factory()->for($user)->create();
    CartItem::factory()->for($cart)->create(['product_variant_id' => coffeePack()->id, 'quantity' => 3]);

    $this->actingAs($user)->post('/checkout', checkoutForm());
    $order = Order::sole();
    $this->flushSession();

    expect($order->user_id)->toBe($user->id);
    $this->actingAs($user)->get("/checkout/thank-you/{$order->uuid}")->assertOk();
});
