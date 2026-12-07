<?php

namespace App\Support\Orders;

use App\Enums\OrderStatus;
use DomainException;

class InvalidOrderTransition extends DomainException
{
    public static function between(OrderStatus $from, OrderStatus $to): self
    {
        return new self("Статус «{$from->getLabel()}» не можна змінити на «{$to->getLabel()}».");
    }
}
