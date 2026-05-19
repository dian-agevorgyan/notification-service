<?php

namespace Database\Factories;

use App\Domain\Enums\NotificationStatus;
use App\Infrastructure\Persistence\Models\Notification;
use App\Infrastructure\Persistence\Models\NotificationRecipient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationRecipient>
 */
class NotificationRecipientFactory extends Factory
{
    protected $model = NotificationRecipient::class;

    public function definition(): array
    {
        return [
            'notification_id' => Notification::factory(),
            'recipient_id' => (string) fake()->uuid(),
            'status' => NotificationStatus::Queued,
            'attempts' => 0,
        ];
    }
}
