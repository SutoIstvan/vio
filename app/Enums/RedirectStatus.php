<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum RedirectStatus: int implements HasLabel
{
    /** The page moved for good: search engines transfer its ranking. */
    case Permanent = 301;

    /** A short-lived detour, e.g. a seasonal promo. */
    case Temporary = 302;

    public function getLabel(): string
    {
        return match ($this) {
            self::Permanent => '301 — назавжди',
            self::Temporary => '302 — тимчасово',
        };
    }
}
