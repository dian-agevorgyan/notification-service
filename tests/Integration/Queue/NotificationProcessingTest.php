<?php

use App\Application\Actions\ProcessNotificationRecipientAction;
use App\Domain\Enums\NotificationStatus;
use App\Infrastructure\Persistence\Models\Notification;
use App\Infrastructure\Persistence\Models\NotificationRecipient;
use App\Infrastructure\Queue\Jobs\SendNotificationRecipientJob;

beforeEach(function (): void {
    config([
        'notifications.providers.sms.failure_rate' => 0,
        'notifications.providers.sms.permanent_failure_rate' => 0,
        'notifications.providers.email.failure_rate' => 0,
        'notifications.providers.email.permanent_failure_rate' => 0,
    ]);
});

it('processes queued recipient and marks as sent', function (): void {
    $notification = Notification::factory()->create([
        'channel' => 'email',
        'message' => 'Integration test',
    ]);

    $recipient = NotificationRecipient::factory()->create([
        'notification_id' => $notification->id,
        'recipient_id' => 'user-process-1',
        'status' => NotificationStatus::Queued,
    ]);

    app(ProcessNotificationRecipientAction::class)->execute($recipient->id);

    $recipient->refresh();
    $notification->refresh();

    expect($recipient->status)->toBe(NotificationStatus::Sent)
        ->and($notification->status)->toBe(NotificationStatus::Sent);
});

it('dispatches and processes job via sync queue', function (): void {
    $notification = Notification::factory()->create(['channel' => 'email']);
    $recipient = NotificationRecipient::factory()->create([
        'notification_id' => $notification->id,
        'status' => NotificationStatus::Queued,
    ]);

    SendNotificationRecipientJob::dispatchSync($recipient->id);

    expect($recipient->fresh()->status)->toBe(NotificationStatus::Sent);
});
