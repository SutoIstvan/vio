<?php

namespace App\Support\Orders;

use App\Enums\DeliveryMethod;
use App\Enums\PaymentMethod;

/**
 * What the buyer filled in at checkout, validated (PlaceOrderRequest).
 */
final readonly class CheckoutDetails
{
    public function __construct(
        /** E.164. */
        public string $phone,
        public string $firstName,
        public string $lastName,
        public ?string $middleName,
        public ?string $email,
        public DeliveryMethod $deliveryMethod,
        /** Nova Poshta city ref and name. */
        public string $cityRef,
        public string $city,
        /** Branch or parcel locker; null for courier delivery. */
        public ?string $warehouseRef,
        public ?string $warehouse,
        /** Courier delivery: null when typed by hand (Nova Poshta was down). */
        public ?string $streetRef,
        public ?string $street,
        public ?string $house,
        public ?string $flat,
        public PaymentMethod $paymentMethod,
        public ?string $comment,
        public bool $doNotCall,
        /** The total the buyer saw when confirming, in kopecks. */
        public int $expectedTotal,
        /** Packs on order the buyer saw: they agreed to wait for these. */
        public int $expectedQuantityOnOrder = 0,
        /** Send the goods in stock at once and the goods on order later, as a separate order. */
        public bool $shipInParts = false,
    ) {}
}
