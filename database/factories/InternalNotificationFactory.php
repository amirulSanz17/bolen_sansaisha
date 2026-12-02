<?php

namespace Database\Factories;

use App\Models\InternalNotification;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InternalNotification>
 */
class InternalNotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'order_id' => Order::factory(),
            'event_key' => Str::uuid()->toString(),
            'event_type' => 'new_order',
            'title' => 'Pesanan baru',
            'summary' => 'Pesanan baru perlu ditinjau.',
            'priority' => 'normal',
            'read_at' => null,
        ];
    }
}
