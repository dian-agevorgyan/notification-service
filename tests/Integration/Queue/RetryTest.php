<?php

use App\Application\Actions\ProcessNotificationRecipientAction;
use App\Application\Services\NotificationProviderResolver;
use App\Domain\Contracts\NotificationProviderInterface;
use App\Domain\Enums\NotificationChannel;
use App\Domain\Enums\NotificationStatus;
use App\Domain\Exceptions\ProviderException;
use App\Infrastructure\Persistence\Models\Notification;
use App\Infrastructure\Persistence\Models\NotificationRecipient;
use App\Infrastructure\Queue\Jobs\DeadLetterNotificationJob;
use App\Infrastructure\Providers\Sms\SmsProviderMock;
use Illuminate\Support\Facades\Queue;

it('retries transient provider failures via job', function (): void {
    $notification = Notification::factory()->create(['channel' => 'email']);
    $recipient = NotificationRecipient::factory()->create([
        'notification_id' => $notification->id,
        'status' => NotificationStatus::Queued,
    ]);

    $attempts = 0;
    $fakeProvider = new class implements NotificationProviderInterface
    {
        public int $attempts = 0;

        public function supports(NotificationChannel $channel): bool
        {
            return $channel === NotificationChannel::Email;
        }

        public function send(string $recipientId, string $message): void
        {
            $this->attempts++;
            if ($this->attempts === 1) {
                throw ProviderException::transient('rate limited');
            }
        }
    };

    app()->singleton(NotificationProviderResolver::class, fn (): NotificationProviderResolver => new NotificationProviderResolver([
        app(SmsProviderMock::class),
        $fakeProvider,
    ]));

    try {
        app(ProcessNotificationRecipientAction::class)->execute($recipient->id);
    } catch (ProviderException) {
    }

    app(ProcessNotificationRecipientAction::class)->execute($recipient->id);

    expect($recipient->fresh()->status)->toBe(NotificationStatus::Sent)
        ->and($fakeProvider->attempts)->toBe(2);
});

it('marks permanent failures and moves to dead letter flow', function (): void {
    Queue::fake();

    $notification = Notification::factory()->create(['channel' => 'email']);
    $recipient = NotificationRecipient::factory()->create([
        'notification_id' => $notification->id,
        'status' => NotificationStatus::Queued,
    ]);

    $fakeProvider = new class implements NotificationProviderInterface
    {
        public function supports(NotificationChannel $channel): bool
        {
            return $channel === NotificationChannel::Email;
        }

        public function send(string $recipientId, string $message): void
        {
            throw ProviderException::permanent('blocked');
        }
    };

    app()->singleton(NotificationProviderResolver::class, fn (): NotificationProviderResolver => new NotificationProviderResolver([
        app(SmsProviderMock::class),
        $fakeProvider,
    ]));

    try {
        app(ProcessNotificationRecipientAction::class)->execute($recipient->id);
    } catch (ProviderException) {
    }

    expect($recipient->fresh()->status)->toBe(NotificationStatus::Failed);
    Queue::assertPushed(DeadLetterNotificationJob::class);
});
