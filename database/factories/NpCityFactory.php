<?php

namespace Database\Factories;

use App\Models\NpCity;
use App\Support\NovaPoshta\DirectorySearch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<NpCity>
 */
class NpCityFactory extends Factory
{
    /**
     * Kyiv, under a random ref.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ref' => (string) Str::uuid(),
            'name_uk' => 'Київ',
            'name_ru' => 'Киев',
            'area_uk' => 'Київська',
            'area_ru' => 'Киевская',
            'type_uk' => 'місто',
            'type_ru' => 'город',
            'search' => DirectorySearch::text(['Київ', 'Киев']),
            'warehouses_count' => 0,
            'is_active' => true,
            'synced_at' => now(),
        ];
    }

    public function named(string $uk, string $ru): static
    {
        return $this->state([
            'name_uk' => $uk,
            'name_ru' => $ru,
            'search' => DirectorySearch::text([$uk, $ru]),
        ]);
    }
}
