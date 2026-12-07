<?php

// Store-wide sales rules. Money is in kopecks.

return [

    // The goods of an order (after the promo discount) must cost at least
    // this much. Delivery is always paid by the buyer to Nova Poshta.
    'min_order_total' => (int) env('SHOP_MIN_ORDER_TOTAL', 100000),

    'cart' => [
        // Guest carts are found by this cookie and kept this many days.
        'cookie' => 'cart_token',
        'lifetime_days' => 90,
        'max_quantity' => 99,
    ],

    // Legal pages linked from checkout, by their Ukrainian slug.
    'pages' => [
        'offer' => 'publichna-oferta',
        'privacy' => 'polityka-konfidentsiynosti',
    ],

];
