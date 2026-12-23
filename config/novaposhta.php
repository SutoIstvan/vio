<?php

// Nova Poshta: the API, the sender of our parcels and parcel defaults.
// Nova Poshta has no sandbox: every waybill made with a real key is real
// (delete test waybills right away, before handing anything over).

return [

    'api_key' => env('NOVA_POSHTA_API_KEY'),

    'url' => env('NOVA_POSHTA_API_URL', 'https://api.novaposhta.ua/v2.0/json/'),

    // Seconds. The directory sync downloads thousands of rows per page.
    'timeout' => 15,
    'sync_timeout' => 120,

    // Our side of every waybill. `php artisan np:sender` lists the refs
    // available to the API key.
    'sender' => [
        'counterparty_ref' => env('NOVA_POSHTA_SENDER_REF'),
        'contact_ref' => env('NOVA_POSHTA_SENDER_CONTACT_REF'),
        'city_ref' => env('NOVA_POSHTA_SENDER_CITY_REF'),
        // The branch we hand parcels over at.
        'warehouse_ref' => env('NOVA_POSHTA_SENDER_WAREHOUSE_REF'),
        // E.164 or 380XXXXXXXXX.
        'phone' => env('NOVA_POSHTA_SENDER_PHONE'),
    ],

    'parcel' => [
        // Used for packs without a shipping weight, grams.
        'default_item_weight_grams' => 300,
        // The box and the filler, grams.
        'packaging_weight_grams' => 100,
        // Parcel lockers need the box size, cm.
        'dimensions' => ['length' => 30, 'width' => 20, 'height' => 10],
        // What the waybill says is inside.
        'description' => 'Кава та продукти харчування',
    ],

];
