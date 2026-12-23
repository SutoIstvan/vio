<?php

namespace App\Support\NovaPoshta;

use App\Models\Order;
use App\Models\OrderItem;

/**
 * What goes on a waybill about the parcel itself. Prefilled from the order
 * (forOrder) and corrected by the manager before the waybill is made.
 */
final readonly class ParcelDetails
{
    public function __construct(
        public int $weightGrams,
        /** Declared value, kopecks: Nova Poshta's liability if the parcel is lost. */
        public int $declaredValue,
        public string $description,
        public int $lengthCm,
        public int $widthCm,
        public int $heightCm,
    ) {}

    /**
     * The packs' shipping weights (a default for packs without one) plus
     * the packaging, the order total as the declared value, the default box.
     */
    public static function forOrder(Order $order): self
    {
        $packs = $order->items()->with('variant')->get()->map(
            fn (OrderItem $item): array => [$item->variant?->shipping_weight_grams, $item->quantity],
        )->all();

        /** @var array{length: int, width: int, height: int} $box */
        $box = config('novaposhta.parcel.dimensions');

        return new self(
            weightGrams: self::weightOf($packs),
            declaredValue: $order->total,
            description: (string) config('novaposhta.parcel.description'),
            lengthCm: $box['length'],
            widthCm: $box['width'],
            heightCm: $box['height'],
        );
    }

    /**
     * Grams of a parcel with these packs, packaging included.
     *
     * @param  iterable<array{0: int|null, 1: int}>  $packs  shipping weight of one pack (null when
     *                                                       unknown) and the quantity
     */
    public static function weightOf(iterable $packs): int
    {
        $defaultWeight = (int) config('novaposhta.parcel.default_item_weight_grams');
        $grams = (int) config('novaposhta.parcel.packaging_weight_grams');

        foreach ($packs as [$weight, $quantity]) {
            $grams += ($weight ?? $defaultWeight) * $quantity;
        }

        return $grams;
    }

    /**
     * Kilograms as Nova Poshta takes them: "1.25", at least 0.1.
     */
    public function weightKg(): string
    {
        return (string) max(0.1, round($this->weightGrams / 1000, 2));
    }

    /**
     * The volumetric weight Nova Poshta charges by, kg (cm³ / 4000).
     */
    public function volumetricWeightKg(): string
    {
        return (string) round($this->lengthCm * $this->widthCm * $this->heightCm / 4000, 2);
    }
}
