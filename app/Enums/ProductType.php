<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ProductType: string implements HasLabel
{
    case Coffee = 'coffee';
    case Drip = 'drip';
    case Capsule = 'capsule';
    case Tea = 'tea';
    case Accessory = 'accessory';
    case Bundle = 'bundle';

    /** Chocolate, cheese, oils, pasta, tinned fish… — told apart by category. */
    case Grocery = 'grocery';

    public function getLabel(): string
    {
        return __("catalog.product_type.{$this->value}");
    }

    /**
     * Whether the product is food: its ingredients, allergens, nutrition
     * facts and storage conditions are shown before purchase.
     */
    public function isFood(): bool
    {
        return $this !== self::Accessory;
    }

    /**
     * Whether the product has a coffee profile: roast, origin, taste scales.
     */
    public function hasCoffeeProfile(): bool
    {
        return in_array($this, [self::Coffee, self::Drip, self::Capsule], true);
    }

    /**
     * Whether a buyer picks a grind: only for whole-bean or ground coffee.
     */
    public function isGrindable(): bool
    {
        return $this === self::Coffee;
    }
}
