<?php

namespace App\Support\NovaPoshta;

/**
 * The shop's side of every waybill (config/novaposhta.php → sender).
 */
final readonly class Sender
{
    public function __construct(
        public string $counterpartyRef,
        public string $contactRef,
        public string $cityRef,
        public string $warehouseRef,
        /** 380XXXXXXXXX. */
        public string $phone,
    ) {}

    /**
     * @throws NovaPoshtaException when a setting is empty
     */
    public static function fromConfig(): self
    {
        $setting = function (string $key, string $env): string {
            $value = config("novaposhta.sender.{$key}");

            return is_string($value) && trim($value) !== '' ? trim($value) : throw NovaPoshtaException::notConfigured($env);
        };

        return new self(
            counterpartyRef: $setting('counterparty_ref', 'NOVA_POSHTA_SENDER_REF'),
            contactRef: $setting('contact_ref', 'NOVA_POSHTA_SENDER_CONTACT_REF'),
            cityRef: $setting('city_ref', 'NOVA_POSHTA_SENDER_CITY_REF'),
            warehouseRef: $setting('warehouse_ref', 'NOVA_POSHTA_SENDER_WAREHOUSE_REF'),
            phone: ltrim($setting('phone', 'NOVA_POSHTA_SENDER_PHONE'), '+'),
        );
    }

    /**
     * Just the city, for delivery estimates; null when not set.
     */
    public static function cityRef(): ?string
    {
        $value = config('novaposhta.sender.city_ref');

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
