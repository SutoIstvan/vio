<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PromoCodeType: string implements HasLabel
{
    /** A percent off the goods. */
    case Percent = 'percent';

    /** A fixed sum off the goods, in kopecks. */
    case Fixed = 'fixed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Percent => 'Відсоток від суми товарів',
            self::Fixed => 'Фіксована сума, ₴',
        };
    }
}
