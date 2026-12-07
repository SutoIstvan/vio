<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * The money side of an order, kept apart from OrderStatus.
 */
enum PaymentStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';

    /** Payment on delivery: the parcel is on its way. */
    case CodPending = 'cod_pending';

    case CodPaid = 'cod_paid';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Очікує оплату',
            self::Paid => 'Оплачено',
            self::Failed => 'Помилка оплати',
            self::Refunded => 'Повернено',
            self::PartiallyRefunded => 'Частково повернено',
            self::CodPending => 'Накладений платіж',
            self::CodPaid => 'Накладений платіж отримано',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending, self::CodPending => 'warning',
            self::Paid, self::CodPaid => 'success',
            self::Failed => 'danger',
            self::Refunded, self::PartiallyRefunded => 'gray',
        };
    }
}
