<?php

use App\Support\Chat\PersonalData;

test('contacts and card numbers are taken out of a message', function (string $message, string $masked) {
    expect(PersonalData::mask($message))->toBe($masked);
})->with([
    'local phone' => ['мій номер 0671234567, дзвоніть', 'мій номер [phone], дзвоніть'],
    'formatted phone' => ['тел. +38 (067) 123-45-67', 'тел. [phone]'],
    'phone with spaces' => ['380 67 123 45 67 - это я', '[phone] - это я'],
    'email' => ['пишите на ivan.petrenko@gmail.com.', 'пишите на [email].'],
    'card' => ['карта 4149 4999 1234 5678', 'карта [card]'],
]);

test('prices, weights and years stay in a message', function (string $message) {
    expect(PersonalData::mask($message))->toBe($message);
})->with([
    'price range' => ['кава від 300 до 1 500 грн'],
    'packs' => ['візьму 2 по 250 г і 1000 г'],
    'year and altitude' => ['урожай 2026, висота 1900-2100 м'],
]);
