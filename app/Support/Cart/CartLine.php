<?php

namespace App\Support\Cart;

use App\Models\CartItem;

/**
 * A priced cart line: what the buyer can actually get of it now.
 */
final readonly class CartLine
{
    /** The product was switched off or has no version in this language. */
    public const string UNAVAILABLE = 'unavailable';

    public const string OUT_OF_STOCK = 'out_of_stock';

    /** Fewer packs are left than were added: the quantity is cut to the stock. */
    public const string LIMITED = 'limited';

    public function __construct(
        public CartItem $item,
        /** Packs that can be bought: the added quantity, or the stock left. */
        public int $quantity,
        public int $maxQuantity,
        public int $unitPrice,
        public ?string $problem,
        /** Of $quantity, packs not on the shelf: brought from the supplier. */
        public int $quantityOnOrder = 0,
    ) {}

    public function isPurchasable(): bool
    {
        return $this->problem !== self::UNAVAILABLE && $this->problem !== self::OUT_OF_STOCK;
    }

    /**
     * Packs on the shelf, sent without waiting for the supplier.
     */
    public function quantityAvailableNow(): int
    {
        return $this->quantity - $this->quantityOnOrder;
    }

    public function total(): int
    {
        return $this->isPurchasable() ? $this->unitPrice * $this->quantity : 0;
    }
}
