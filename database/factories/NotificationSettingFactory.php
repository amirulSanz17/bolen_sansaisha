<?php

namespace Database\Factories;

use App\Models\NotificationSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationSetting>
 */
class NotificationSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'triggers' => array_keys(NotificationSetting::TRIGGERS),
            'priority_mode' => 'mixed',
            'recipient_roles' => array_keys(NotificationSetting::RECIPIENT_ROLES),
            'due_soon_hours' => 1,
            'updated_by' => null,
        ];
    }
}
