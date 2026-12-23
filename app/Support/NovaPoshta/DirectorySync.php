<?php

namespace App\Support\NovaPoshta;

use App\Enums\NpWarehouseType;
use App\Models\NpCity;
use App\Models\NpWarehouse;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Copies the Nova Poshta directory of cities, branches and parcel lockers
 * into np_cities and np_warehouses. What disappeared from the directory
 * is switched off, never deleted: old orders still point at it.
 */
class DirectorySync
{
    public const int CITIES_PER_PAGE = 2000;

    public const int WAREHOUSES_PER_PAGE = 5000;

    /** Rows per insert statement: SQLite limits the bound values. */
    protected const int UPSERT_CHUNK = 500;

    public function __construct(protected NovaPoshtaClient $client) {}

    /**
     * @param  (Closure(string): void)|null  $progress  told about every page
     * @return array{cities: int, warehouses: int}
     *
     * @throws NovaPoshtaException when a page can't be loaded; nothing is
     *                             switched off then
     */
    public function run(?Closure $progress = null): array
    {
        $startedAt = CarbonImmutable::now()->startOfSecond();
        $progress ??= fn (string $message): null => null;

        $cities = $this->syncPages('getCities', self::CITIES_PER_PAGE, $startedAt, $progress, $this->storeCities(...));
        $warehouses = $this->syncPages('getWarehouses', self::WAREHOUSES_PER_PAGE, $startedAt, $progress, $this->storeWarehouses(...));

        // Only after a complete download: a failed page must not switch off half the country.
        NpCity::query()->where('synced_at', '<', $startedAt)->orWhereNull('synced_at')->update(['is_active' => false]);
        NpWarehouse::query()->where('synced_at', '<', $startedAt)->orWhereNull('synced_at')->update(['is_active' => false]);
        $this->countWarehouses();

        return ['cities' => $cities, 'warehouses' => $warehouses];
    }

    /**
     * @param  Closure(string): void  $progress
     * @param  Closure(list<array<string, mixed>>, CarbonImmutable): int  $store
     * @return int rows stored
     */
    protected function syncPages(string $method, int $perPage, CarbonImmutable $syncedAt, Closure $progress, Closure $store): int
    {
        $model = $method === 'getCities' ? 'Address' : 'AddressGeneral';
        $stored = 0;

        for ($page = 1; ; $page++) {
            $rows = $this->client->call($model, $method, [
                'Page' => (string) $page,
                'Limit' => (string) $perPage,
            ], (int) config('novaposhta.sync_timeout'));

            $stored += $store($rows, $syncedAt);
            $progress("{$method}: page {$page}, ".count($rows).' rows');

            if (count($rows) < $perPage) {
                return $stored;
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function storeCities(array $rows, CarbonImmutable $syncedAt): int
    {
        $cities = [];

        foreach ($rows as $row) {
            $ref = self::string($row, 'Ref');
            $nameUk = self::string($row, 'Description');

            if ($ref === null || $nameUk === null) {
                continue;
            }

            $nameRu = self::string($row, 'DescriptionRu') ?? $nameUk;

            $cities[] = [
                'ref' => $ref,
                'name_uk' => $nameUk,
                'name_ru' => $nameRu,
                'area_uk' => self::string($row, 'AreaDescription'),
                'area_ru' => self::string($row, 'AreaDescriptionRu'),
                'type_uk' => self::string($row, 'SettlementTypeDescription'),
                'type_ru' => self::string($row, 'SettlementTypeDescriptionRu'),
                'search' => DirectorySearch::text([$nameUk, $nameRu]),
                'is_active' => true,
                'synced_at' => $syncedAt,
            ];
        }

        $this->upsert(NpCity::class, $cities);

        return count($cities);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function storeWarehouses(array $rows, CarbonImmutable $syncedAt): int
    {
        $warehouses = [];

        foreach ($rows as $row) {
            $ref = self::string($row, 'Ref');
            $cityRef = self::string($row, 'CityRef');
            $nameUk = self::string($row, 'Description');
            $type = NpWarehouseType::fromCategory(self::string($row, 'CategoryOfWarehouse') ?? '');

            if ($ref === null || $cityRef === null || $nameUk === null || $type === null) {
                continue;
            }

            $nameRu = self::string($row, 'DescriptionRu') ?? $nameUk;
            $addressUk = self::string($row, 'ShortAddress');
            $addressRu = self::string($row, 'ShortAddressRu') ?? $addressUk;

            $warehouses[] = [
                'ref' => $ref,
                'city_ref' => $cityRef,
                'type' => $type->value,
                'number' => self::string($row, 'Number') ?? '',
                'name_uk' => $nameUk,
                'name_ru' => $nameRu,
                'short_address_uk' => $addressUk,
                'short_address_ru' => $addressRu,
                'search' => DirectorySearch::text([$nameUk, $nameRu, $addressUk, $addressRu]),
                'max_weight_kg' => self::maxWeight($row),
                'latitude' => self::coordinate($row, 'Latitude'),
                'longitude' => self::coordinate($row, 'Longitude'),
                'schedule' => is_array($row['Schedule'] ?? null) ? json_encode($row['Schedule'], JSON_UNESCAPED_UNICODE) : null,
                'is_active' => ($row['WarehouseStatus'] ?? 'Working') === 'Working' && ($row['DenyToSelect'] ?? '0') !== '1',
                'synced_at' => $syncedAt,
            ];
        }

        $this->upsert(NpWarehouse::class, $warehouses);

        return count($warehouses);
    }

    /**
     * @param  class-string<NpCity|NpWarehouse>  $model
     * @param  list<array<string, mixed>>  $rows
     */
    protected function upsert(string $model, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $columns = array_values(array_diff(array_keys($rows[0]), ['ref']));

        DB::transaction(function () use ($model, $rows, $columns): void {
            foreach (array_chunk($rows, self::UPSERT_CHUNK) as $chunk) {
                $model::query()->upsert($chunk, ['ref'], [...$columns, 'updated_at']);
            }
        });
    }

    protected function countWarehouses(): void
    {
        DB::table('np_cities')->update([
            'warehouses_count' => DB::raw('(select count(*) from np_warehouses where np_warehouses.city_ref = np_cities.ref and np_warehouses.is_active = 1)'),
        ]);
    }

    /**
     * The heaviest parcel accepted, kg: the smaller of the per-seat and
     * total limits that are set; null when neither is.
     *
     * @param  array<string, mixed>  $row
     */
    protected static function maxWeight(array $row): ?int
    {
        $limits = array_filter([
            (int) ($row['PlaceMaxWeightAllowed'] ?? 0),
            (int) ($row['TotalMaxWeightAllowed'] ?? 0),
        ], fn (int $limit): bool => $limit > 0);

        return $limits === [] ? null : min($limits);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected static function coordinate(array $row, string $key): ?string
    {
        $value = self::string($row, $key);

        return $value === null || (float) $value === 0.0 ? null : $value;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected static function string(array $row, string $key): ?string
    {
        $value = $row[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
