<?php

use App\Infrastructure\Persistence\Models\Notification;
use App\Infrastructure\Queue\Jobs\SendNotificationRecipientJob;
use Illuminate\Support\Facades\Queue;

it('does not create duplicate notifications for the same idempotency key', function (): void {
    Queue::fake();

    $payload = [
        'channel' => 'sms',
        'message' => 'Code 1234',
        'recipient_ids' => ['user-9'],
        'priority' => 'normal',
        'idempotency_key' => 'duplicate-key-1',
    ];

    $first = $this->postJson('/api/v1/notifications/send', $payload)->assertAccepted();
    $second = $this->postJson('/api/v1/notifications/send', $payload)->assertAccepted();

    expect($first->json('data.id'))->toBe($second->json('data.id'));
    expect(Notification::query()->count())->toBe(1);
    Queue::assertPushed(SendNotificationRecipientJob::class, 1);
});
