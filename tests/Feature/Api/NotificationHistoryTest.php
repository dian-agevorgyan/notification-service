<?php

use App\Domain\Enums\NotificationStatus;
use App\Infrastructure\Persistence\Models\Notification;
use App\Infrastructure\Persistence\Models\NotificationRecipient;

it('lists notifications for a user with pagination and status filter', function (): void {
    $notification = Notification::factory()->create(['status' => NotificationStatus::Sent]);

    NotificationRecipient::factory()->create([
        'notification_id' => $notification->id,
        'recipient_id' => 'user-100',
        'status' => NotificationStatus::Sent,
    ]);

    $other = Notification::factory()->create();
    NotificationRecipient::factory()->create([
        'notification_id' => $other->id,
        'recipient_id' => 'user-200',
        'status' => NotificationStatus::Queued,
    ]);

    $this->getJson('/api/v1/users/user-100/notifications?per_page=10')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v1/users/user-100/notifications?status=sent')
        ->assertOk()
        ->assertJsonPath('data.0.status', 'sent');
});
