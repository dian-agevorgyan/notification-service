<?php

use App\Domain\Enums\NotificationStatus;
use App\Infrastructure\Persistence\Models\Notification;
use App\Infrastructure\Queue\Jobs\SendNotificationRecipientJob;
use Illuminate\Support\Facades\Queue;

it('accepts bulk notification send and enqueues jobs', function (): void {
    Queue::fake();

    $response = $this->postJson('/api/v1/notifications/send', [
        'channel' => 'email',
        'message' => 'Hello team',
        'recipient_ids' => ['user-1', 'user-2'],
        'priority' => 'high',
        'idempotency_key' => 'idem-send-1',
    ], ['X-Correlation-ID' => 'corr-123']);

    $response->assertAccepted()
        ->assertJsonPath('data.channel', 'email')
        ->assertJsonPath('data.priority', 'high')
        ->assertJsonPath('data.status', 'queued')
        ->assertHeader('X-Correlation-ID', 'corr-123');

    expect(Notification::query()->count())->toBe(1);
    Queue::assertPushed(SendNotificationRecipientJob::class, 2);
    Queue::assertPushedOn('notifications-high', SendNotificationRecipientJob::class);
});

it('validates send payload', function (): void {
    $this->postJson('/api/v1/notifications/send', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['channel', 'message', 'recipient_ids', 'priority', 'idempotency_key']);
});

it('returns notification details by id', function (): void {
    $notification = Notification::factory()
        ->has(
            \App\Infrastructure\Persistence\Models\NotificationRecipient::factory()->state([
                'recipient_id' => 'user-42',
                'status' => NotificationStatus::Queued,
            ]),
            'recipients',
        )
        ->create();

    $this->getJson("/api/v1/notifications/{$notification->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $notification->id);
});
