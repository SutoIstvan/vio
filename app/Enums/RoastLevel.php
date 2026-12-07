<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum RoastLevel: string implements HasLabel
{
    case Light = 'light';
    case MediumLight = 'medium_light';
    case Medium = 'medium';
    case MediumDark = 'medium_dark';
    case Dark = 'dark';

    public function getLabel(): string
    {
        return __("catalog.roast_level.{$this->value}");
    }

    /**
     * Position on the 1–5 roast scale shown on cards and product pages.
     */
    public function step(): int
    {
        return array_search($this, self::cases(), true) + 1;
    }
}
