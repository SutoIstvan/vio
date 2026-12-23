<?php

namespace Database\Factories;

use App\Enums\NpWarehouseType;
use App\Models\NpCity;
use App\Models\NpWarehouse;
use App\Support\NovaPoshta\DirectorySearch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<NpWarehouse>
 */
class NpWarehouseFactory extends Factory
{
    /**
     * Branch №12 of a new city.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ref' => (string) Str::uuid(),
            'city_ref' => NpCity::factory(),
            'type' => NpWarehouseType::Branch,
            ...self::names('12', 'Відділення №12: вул. Хрещатик, 22', 'Отделение №12: ул. Крещатик, 22'),
            'max_weight_kg' => 30,
            'is_active' => true,
            'synced_at' => now(),
        ];
    }

    public function postomat(string $number = '5501'): static
    {
        return $this->state([
            'type' => NpWarehouseType::Postomat,
            'max_weight_kg' => 20,
            ...self::names($number, "Поштомат №{$number}: вул. Велика Васильківська, 5", "Почтомат №{$number}: ул. Большая Васильковская, 5"),
        ]);
    }

    public function number(string $number, string $street = 'вул. Хрещатик, 22'): static
    {
        return $this->state(self::names($number, "Відділення №{$number}: {$street}", "Отделение №{$number}: {$street}"));
    }

    /**
     * @return array<string, string>
     */
    protected static function names(string $number, string $uk, string $ru): array
    {
        return [
            'number' => $number,
            'name_uk' => $uk,
            'name_ru' => $ru,
            'search' => DirectorySearch::text([$uk, $ru]),
        ];
    }
}
