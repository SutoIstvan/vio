<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    /** Visa / Mastercard, Apple Pay, Google Pay through LiqPay. */
    case Card = 'card';

    /** Cash on delivery (Nova Poshta): not offered at launch. */
    case CashOnDelivery = 'cod';

    /**
     * Methods a buyer may choose at checkout.
     *
     * @return list<self>
     */
    public static function available(): array
    {
        return [self::Card];
    }

    /**
     * The status an order starts in when paid this way.
     */
    public function initialOrderStatus(): OrderStatus
    {
        return match ($this) {
            self::Card => OrderStatus::AwaitingPayment,
            self::CashOnDelivery => OrderStatus::New,
        };
    }

    public function initialPaymentStatus(): PaymentStatus
    {
        return match ($this) {
            self::Card => PaymentStatus::Pending,
            self::CashOnDelivery => PaymentStatus::CodPending,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Card => 'Карткою онлайн',
            self::CashOnDelivery => 'Накладений платіж',
        };
    }
}
