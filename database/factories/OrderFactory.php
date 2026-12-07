<?php

namespace Database\Factories;

use App\Enums\DeliveryMethod;
use App\Enums\Locale;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * A card order to a Nova Poshta branch, waiting for payment, without lines
     * (add OrderItem::factory()->for($order)).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'locale' => Locale::Uk,
            'status' => OrderStatus::AwaitingPayment,
            'payment_status' => PaymentStatus::Pending,
            'payment_method' => PaymentMethod::Card,
            'delivery_method' => DeliveryMethod::Warehouse,
            'first_name' => 'Олена',
            'last_name' => 'Коваленко',
            'phone' => '+38067'.fake()->numerify('#######'),
            'subtotal' => 126000,
            'total' => 126000,
            'np_city_name' => 'Київ',
            'np_warehouse_name' => 'Відділення №12',
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
