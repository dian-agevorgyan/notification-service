<?php

namespace Database\Factories;

use App\Domain\Enums\NotificationChannel;
use App\Domain\Enums\NotificationPriority;
use App\Domain\Enums\NotificationStatus;
use App\Infrastructure\Persistence\Models\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'channel' => NotificationChannel::Email,
            'message' => fake()->sentence(),
            'priority' => NotificationPriority::Normal,
            'status' => NotificationStatus::Queued,
            'idempotency_key' => Str::uuid()->toString(),
            'correlation_id' => Str::uuid()->toString(),
        ];
    }
}
