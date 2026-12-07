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
        public string $city,
        /** Branch or parcel locker; null for courier delivery. */
        public ?string $warehouse,
        public ?string $street,
        public ?string $house,
        public ?string $flat,
        public PaymentMethod $paymentMethod,
        public ?string $comment,
        public bool $doNotCall,
        /** The total the buyer saw when confirming, in kopecks. */
        public int $expectedTotal,
    ) {}
}
