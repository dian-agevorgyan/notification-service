<?php

declare(strict_types=1);

namespace App\Application\Actions;

use App\Application\Services\NotificationProviderResolver;
use App\Domain\Contracts\NotificationRepositoryInterface;
use App\Domain\Enums\NotificationStatus;
use App\Domain\Events\NotificationRecipientFailed;
use App\Domain\Events\NotificationRecipientSent;
use App\Domain\Exceptions\ProviderException;
use App\Infrastructure\Persistence\Models\NotificationRecipient;
use App\Infrastructure\Queue\Jobs\DeadLetterNotificationJob;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ProcessNotificationRecipientAction
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notificationRepository,
        private readonly NotificationProviderResolver $providerResolver,
    ) {}

    public function execute(string $recipientRecordId): void
    {
        $recipient = NotificationRecipient::query()
            ->with('notification')
            ->findOrFail($recipientRecordId);

        if ($recipient->status->isTerminal()) {
            Log::info('notification.recipient.skipped_terminal', [
                'recipient_record_id' => $recipient->id,
                'status' => $recipient->status->value,
            ]);

            return;
        }

        $notification = $recipient->notification;
        $correlationId = $notification->correlation_id;

        $this->notificationRepository->updateRecipientStatus(
            $recipient,
            NotificationStatus::Processing,
        );

        try {
            $provider = $this->providerResolver->resolve($notification->channel);
            $provider->send($recipient->recipient_id, $notification->message);

            $this->notificationRepository->updateRecipientStatus(
                $recipient->fresh(),
                NotificationStatus::Sent,
            );

            $this->notificationRepository->refreshAggregateStatus($notification->fresh());

            NotificationRecipientSent::dispatch(
                $notification->id,
                $recipient->recipient_id,
                $correlationId,
            );

            Log::info('notification.recipient.sent', [
                'correlation_id' => $correlationId,
                'notification_id' => $notification->id,
                'recipient_id' => $recipient->recipient_id,
            ]);
        } catch (ProviderException $exception) {
            $this->handleFailure($recipient, $exception->getMessage(), $exception->isPermanent);
            throw $exception;
        } catch (Throwable $exception) {
            $this->handleFailure($recipient, $exception->getMessage(), false);
            throw $exception;
        }
    }

    private function handleFailure(
        NotificationRecipient $recipient,
        string $reason,
        bool $permanent,
    ): void {
        $recipient->increment('attempts');

        if (! $permanent) {
            $this->notificationRepository->updateRecipientStatus(
                $recipient->fresh(),
                NotificationStatus::Queued,
                $reason,
            );

            return;
        }

        $this->notificationRepository->updateRecipientStatus(
            $recipient->fresh(),
            NotificationStatus::Failed,
            $reason,
        );

        $notification = $recipient->notification;
        $this->notificationRepository->refreshAggregateStatus($notification->fresh());

        DeadLetterNotificationJob::dispatch($recipient->id, $reason)
            ->onQueue(config('notifications.dead_letter_queue', 'notifications-dead-letter'));

        NotificationRecipientFailed::dispatch(
            $notification->id,
            $recipient->id,
            $notification->correlation_id,
            $reason,
            true,
        );

        Log::error('notification.recipient.failed_permanent', [
            'correlation_id' => $notification->correlation_id,
            'notification_id' => $notification->id,
            'recipient_record_id' => $recipient->id,
            'reason' => $reason,
        ]);
    }
}
