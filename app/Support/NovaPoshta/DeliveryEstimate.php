<?php

namespace App\Support\NovaPoshta;

use App\Enums\DeliveryMethod;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * What delivery to a city will roughly cost the buyer and when it arrives,
 * by Nova Poshta's own calculator, shown at checkout. Answers are cached:
 * the tariff depends on the city, the service and the weight band only.
 */
class DeliveryEstimate
{
    /** Weight band, grams: estimates are made for the band's upper bound. */
    protected const int WEIGHT_STEP = 500;

    /** Declared value band, kopecks (500 ₴). */
    protected const int VALUE_STEP = 50000;

    protected const int CACHE_HOURS = 6;

    public function __construct(protected NovaPoshtaClient $client) {}

    /**
     * Null when the shop's city isn't set; each part is null when Nova
     * Poshta couldn't tell.
     *
     * @return array{cost: int|null, date: CarbonImmutable|null}|null
     */
    public function for(string $cityRef, DeliveryMethod $method, int $weightGrams, int $declaredValue): ?array
    {
        $senderCity = Sender::cityRef();

        if ($senderCity === null) {
            return null;
        }

        $service = $method === DeliveryMethod::Courier ? 'WarehouseDoors' : 'WarehouseWarehouse';
        $weight = max(1, (int) ceil($weightGrams / self::WEIGHT_STEP)) * self::WEIGHT_STEP;
        $value = max(1, (int) ceil($declaredValue / self::VALUE_STEP)) * self::VALUE_STEP;
        $today = CarbonImmutable::now();

        // Plain values only: the cache store unserializes no objects.
        $cost = $this->remember("np:price:{$cityRef}:{$service}:{$weight}:{$value}", fn (): ?int => $this->cost($senderCity, $cityRef, $service, $weight, $value));
        $date = $this->remember("np:date:{$cityRef}:{$service}:{$today->toDateString()}", fn (): ?string => $this->date($senderCity, $cityRef, $service, $today));

        return [
            'cost' => is_int($cost) ? $cost : null,
            'date' => is_string($date) ? CarbonImmutable::parse($date) : null,
        ];
    }

    /**
     * Null (and nothing cached) when Nova Poshta fails.
     *
     * @param  Closure(): (int|string|null)  $callback
     */
    protected function remember(string $key, Closure $callback): int|string|null
    {
        try {
            return Cache::remember($key, now()->addHours(self::CACHE_HOURS), $callback);
        } catch (NovaPoshtaException) {
            return null;
        }
    }

    /**
     * Kopecks.
     */
    protected function cost(string $senderCity, string $cityRef, string $service, int $weightGrams, int $declaredValue): ?int
    {
        $price = $this->client->call('InternetDocument', 'getDocumentPrice', [
            'CitySender' => $senderCity,
            'CityRecipient' => $cityRef,
            'ServiceType' => $service,
            'CargoType' => 'Parcel',
            'Weight' => (string) ($weightGrams / 1000),
            'Cost' => (string) intdiv($declaredValue, 100),
            'SeatsAmount' => '1',
        ])[0] ?? [];

        return isset($price['Cost']) && is_numeric($price['Cost']) ? (int) round((float) $price['Cost'] * 100) : null;
    }

    /**
     * Y-m-d.
     */
    protected function date(string $senderCity, string $cityRef, string $service, CarbonImmutable $today): ?string
    {
        $answer = $this->client->call('InternetDocument', 'getDocumentDeliveryDate', [
            'CitySender' => $senderCity,
            'CityRecipient' => $cityRef,
            'ServiceType' => $service,
            'DateTime' => $today->format('d.m.Y'),
        ])[0] ?? [];

        $date = $answer['DeliveryDate']['date'] ?? null;

        return is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}/', $date) === 1 ? substr($date, 0, 10) : null;
    }
}
