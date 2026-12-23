<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Where an order is in its life. Changed only through OrderStateMachine,
 * which allows the transitions listed in next().
 */
enum OrderStatus: string implements HasColor, HasLabel
{
    /** Placed with payment on delivery; waits for a manager. */
    case New = 'new';

    /** Placed with card payment; waits for the money. */
    case AwaitingPayment = 'awaiting_payment';

    /**
     * Has goods on order: waits for them to come from the supplier and for
     * their price to be confirmed (ConfirmBackorder), then goes on as if
     * just placed.
     */
    case AwaitingStock = 'awaiting_stock';

    case Confirmed = 'confirmed';

    /** Being roasted and packed. */
    case Processing = 'processing';

    case Shipped = 'shipped';

    case InTransit = 'in_transit';

    /** Waiting at the Nova Poshta branch or parcel locker. */
    case Arrived = 'arrived';

    case Delivered = 'delivered';

    case Completed = 'completed';

    case Cancelled = 'cancelled';

    /** The buyer did not collect the parcel. */
    case Refused = 'refused';

    /** The goods came back to the shop. */
    case Returned = 'returned';

    /**
     * Statuses this one may change to.
     *
     * @return list<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::New => [self::AwaitingPayment, self::Confirmed, self::Cancelled],
            self::AwaitingPayment => [self::Confirmed, self::Cancelled],
            self::AwaitingStock => [self::AwaitingPayment, self::New, self::Cancelled],
            self::Confirmed => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled],
            // Back to processing when the waybill is deleted before handover.
            self::Shipped => [self::InTransit, self::Arrived, self::Delivered, self::Refused, self::Processing],
            self::InTransit => [self::Arrived, self::Delivered, self::Refused],
            self::Arrived => [self::Delivered, self::Refused],
            self::Delivered => [self::Completed, self::Returned],
            self::Refused => [self::Returned],
            self::Completed, self::Cancelled, self::Returned => [],
        };
    }

    public function canChangeTo(self $status): bool
    {
        return in_array($status, $this->next(), true);
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Новий',
            self::AwaitingPayment => 'Очікує оплату',
            self::AwaitingStock => 'Очікує надходження',
            self::Confirmed => 'Підтверджено',
            self::Processing => 'Обсмажуємо / збираємо',
            self::Shipped => 'Відправлено',
            self::InTransit => 'У дорозі',
            self::Arrived => 'У відділенні',
            self::Delivered => 'Отримано',
            self::Completed => 'Виконано',
            self::Cancelled => 'Скасовано',
            self::Refused => 'Відмова',
            self::Returned => 'Повернення',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New, self::AwaitingPayment, self::AwaitingStock => 'warning',
            self::Confirmed, self::Processing => 'info',
            self::Shipped, self::InTransit, self::Arrived => 'primary',
            self::Delivered, self::Completed => 'success',
            self::Cancelled, self::Refused, self::Returned => 'danger',
        };
    }
}
