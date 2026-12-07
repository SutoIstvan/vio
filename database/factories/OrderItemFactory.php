<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * A line without a catalog pack behind it (a snapshot only).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_name' => ['uk' => 'Ефіопія Іргачеффе', 'ru' => 'Эфиопия Иргачеффе'],
            'sku' => 'VIO-'.fake()->unique()->numerify('#####'),
            'size_label' => '250 г',
            'unit_price' => 42000,
            'quantity' => 1,
            'total' => 42000,
        ];
    }
}
