<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_number' => 'BS-'.fake()->unique()->numerify('########-####'),
            'type' => 'po',
            'customer_id' => null,
            'user_id' => User::factory(),
            'order_date' => now()->toDateString(),
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time' => null,
            'status' => 'pending',
            'payment_status' => 'belum_dibayar',
            'notes' => null,
            'subtotal' => '1000.00',
            'discount' => '0.00',
            'total_amount' => '1000.00',
            'amount_paid' => '0.00',
            'amount_due' => '1000.00',
        ];
    }
}
