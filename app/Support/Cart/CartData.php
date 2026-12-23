<?php

namespace App\Support\Cart;

use App\Enums\Locale;
use App\Support\Media\ResponsivePicture;
use App\Support\Orders\BackorderTime;

/**
 * The `cart` prop shared with every storefront page
 * (resources/js/types/cart.ts).
 *
 * @phpstan-import-type PictureData from ResponsivePicture
 *
 * @phpstan-type CartLineData array{
 *     id: int,
 *     name: string,
 *     url: string|null,
 *     image: PictureData|null,
 *     size: string|null,
 *     grind: string|null,
 *     unitPrice: int,
 *     quantity: int,
 *     maxQuantity: int,
 *     total: int,
 *     problem: string|null,
 *     onOrder: array{quantity: int, days: array{min: int, max: int}}|null,
 * }
 * @phpstan-type CartProps array{
 *     count: int,
 *     lines: list<CartLineData>,
 *     subtotal: int,
 *     discount: int,
 *     total: int,
 *     promo: array{code: string, error: string|null}|null,
 *     minOrder: array{total: int, remaining: int},
 *     canCheckOut: bool,
 *     onOrder: array{quantity: int, days: array{min: int, max: int}, canShipInParts: bool}|null,
 * }
 */
class CartData
{
    /**
     * @return CartProps
     */
    public static function from(PricedCart $cart, Locale $locale): array
    {
        return [
            'count' => $cart->count(),
            'lines' => array_map(fn (CartLine $line): array => self::line($line, $locale), $cart->lines),
            'subtotal' => $cart->subtotal(),
            'discount' => $cart->discount(),
            'total' => $cart->total(),
            'promo' => $cart->promoCode === null ? null : [
                'code' => $cart->promoCode->code,
                'error' => $cart->promoError,
            ],
            'minOrder' => [
                'total' => $cart->minOrderTotal,
                'remaining' => $cart->remainingToMinimum(),
            ],
            'canCheckOut' => $cart->canCheckOut(),
            'onOrder' => $cart->quantityOnOrder() === 0 ? null : [
                'quantity' => $cart->quantityOnOrder(),
                'days' => BackorderTime::days(),
                'canShipInParts' => $cart->canShipInParts(),
            ],
        ];
    }

    /**
     * @return CartLineData
     */
    protected static function line(CartLine $line, Locale $locale): array
    {
        $item = $line->item;
        $product = $item->variant->product;
        // A line that can't be bought in this language still needs a name
        // so the buyer can see what to remove.
        $name = $product->translation('name', $locale) ?? $product->translation('name', Locale::default());
        $image = $product->getFirstMedia('images');

        return [
            'id' => $item->id,
            'name' => (string) $name,
            'url' => $line->problem === CartLine::UNAVAILABLE ? null : $product->urlFor($locale),
            'image' => $image === null ? null : ResponsivePicture::fromMedia($image, (string) $name),
            'size' => $item->variant->sizeLabel(),
            'grind' => $item->grindOption?->translation('name', $locale),
            'unitPrice' => $line->unitPrice,
            'quantity' => $line->quantity,
            'maxQuantity' => $line->maxQuantity,
            'total' => $line->total(),
            'problem' => $line->problem,
            'onOrder' => $line->quantityOnOrder === 0 ? null : [
                'quantity' => $line->quantityOnOrder,
                'days' => BackorderTime::days(),
            ],
        ];
    }
}
