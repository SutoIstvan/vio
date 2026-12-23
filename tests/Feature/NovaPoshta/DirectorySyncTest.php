<?php

use App\Enums\NpWarehouseType;
use App\Models\NpCity;
use App\Models\NpWarehouse;

const KYIV_REF = '8d5a980d-391c-11dd-90d9-001a92567626';

/**
 * A city as Address.getCities returns it.
 *
 * @return array<string, mixed>
 */
function npCityRow(string $ref = KYIV_REF, string $uk = 'Київ', string $ru = 'Киев'): array
{
    return [
        'Ref' => $ref,
        'Description' => $uk,
        'DescriptionRu' => $ru,
        'AreaDescription' => 'Київська',
        'AreaDescriptionRu' => 'Киевская',
        'SettlementTypeDescription' => 'місто',
        'SettlementTypeDescriptionRu' => 'город',
    ];
}

/**
 * A pickup point as AddressGeneral.getWarehouses returns it.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function npWarehouseRow(string $ref, string $category = 'Branch', array $overrides = []): array
{
    return [
        'Ref' => $ref,
        'CityRef' => KYIV_REF,
        'CategoryOfWarehouse' => $category,
        'Number' => '1',
        'Description' => 'Відділення №1: вул. Пирогівський шлях, 135',
        'DescriptionRu' => 'Отделение №1: ул. Пироговский путь, 135',
        'ShortAddress' => 'Київ, Пирогівський шлях, 135',
        'ShortAddressRu' => 'Киев, Пироговский путь, 135',
        'PlaceMaxWeightAllowed' => '1100',
        'TotalMaxWeightAllowed' => '0',
        'Latitude' => '50.354786000000000',
        'Longitude' => '30.542884000000000',
        'Schedule' => ['Monday' => '08:00-21:00'],
        'WarehouseStatus' => 'Working',
        'DenyToSelect' => '0',
        ...$overrides,
    ];
}

test('the sync copies cities and the pickup points buyers can use, in both languages', function () {
    fakeNovaPoshta([
        'Address.getCities' => [npCityRow()],
        'AddressGeneral.getWarehouses' => [
            npWarehouseRow('w-branch'),
            npWarehouseRow('w-store', 'Store', ['PlaceMaxWeightAllowed' => '0', 'TotalMaxWeightAllowed' => '30']),
            npWarehouseRow('w-postomat', 'Postomat', ['PlaceMaxWeightAllowed' => '0', 'TotalMaxWeightAllowed' => '20']),
            npWarehouseRow('w-dropoff', 'DropOff'),
            npWarehouseRow('w-fulfilment', 'Fulfillment'),
            npWarehouseRow('w-closed', 'Branch', ['WarehouseStatus' => 'Closed']),
        ],
    ]);

    $this->artisan('np:sync-directory')->assertSuccessful();

    expect(NpCity::sole())
        ->only(['ref', 'name_uk', 'name_ru', 'area_uk', 'is_active'])
        ->toBe(['ref' => KYIV_REF, 'name_uk' => 'Київ', 'name_ru' => 'Киев', 'area_uk' => 'Київська', 'is_active' => true])
        ->and(NpCity::sole()->warehouses_count)->toBe(3)
        ->and(NpWarehouse::query()->orderBy('ref')->get()->mapWithKeys(fn (NpWarehouse $point): array => [
            $point->ref => [$point->type, $point->max_weight_kg, $point->is_active],
        ])->all())->toBe([
            'w-branch' => [NpWarehouseType::Branch, 1100, true],
            'w-closed' => [NpWarehouseType::Branch, 1100, false],
            'w-postomat' => [NpWarehouseType::Postomat, 20, true],
            'w-store' => [NpWarehouseType::Branch, 30, true],
        ])
        ->and(NpWarehouse::find('w-branch')->name_ru)->toBe('Отделение №1: ул. Пироговский путь, 135');
});

test('the sync reads every page', function () {
    fakeNovaPoshta([
        'Address.getCities' => fn (array $properties): array => $properties['Page'] === '1'
            ? array_map(fn (int $index): array => npCityRow("city-{$index}"), range(1, 2000))
            : [npCityRow('city-last')],
        'AddressGeneral.getWarehouses' => [],
    ]);

    $this->artisan('np:sync-directory')->assertSuccessful();

    expect(NpCity::count())->toBe(2001);
});

test('what left the directory is switched off, not deleted', function () {
    $gone = NpWarehouse::factory()
        ->for(NpCity::factory()->state(['synced_at' => now()->subDay()]), 'city')
        ->create(['synced_at' => now()->subDay()]);
    fakeNovaPoshta([
        'Address.getCities' => [npCityRow()],
        'AddressGeneral.getWarehouses' => [npWarehouseRow('w-branch')],
    ]);

    $this->artisan('np:sync-directory')->assertSuccessful();

    expect($gone->fresh()->is_active)->toBeFalse()
        ->and($gone->city->fresh()->is_active)->toBeFalse()
        ->and(NpWarehouse::find('w-branch')->is_active)->toBeTrue();
});

test('a failed download switches nothing off', function () {
    $point = NpWarehouse::factory()->create(['synced_at' => now()->subDay()]);
    fakeNovaPoshta([
        'Address.getCities' => [npCityRow()],
        'AddressGeneral.getWarehouses' => 'Internal error',
    ]);

    $this->artisan('np:sync-directory')->assertFailed();

    expect($point->fresh()->is_active)->toBeTrue();
});
