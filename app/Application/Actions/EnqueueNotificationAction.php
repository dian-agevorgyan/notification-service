<?php

declare(strict_types=1);

namespace App\Application\Actions;

use App\Application\DTO\SendNotificationData;
use App\Application\Services\IdempotencyService;
use App\Domain\Contracts\NotificationRepositoryInterface;
use App\Domain\Exceptions\IdempotencyConflictException;
use App\Infrastructure\Persistence\Models\Notification;
use App\Infrastructure\Queue\Jobs\SendNotificationRecipientJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class EnqueueNotificationAction
{
    public function __construct(
        private readonly IdempotencyService $idempotencyService,
        private readonly NotificationRepositoryInterface $notificationRepository,
    ) {}

    /**
     * @throws IdempotencyConflictException
     */
    public function execute(SendNotificationData $data, string $correlationId): Notification
    {
        try {
            return $this->idempotencyService->execute(
                $data->idempotencyKey,
                fn (): Notification => $this->createAndDispatch($data, $correlationId),
            );
        } catch (IdempotencyConflictException $exception) {
            $existing = $this->notificationRepository->findById($exception->existingNotificationId);

            if ($existing !== null) {
                return $existing;
            }

            throw $exception;
        }
    }

    private function createAndDispatch(SendNotificationData $data, string $correlationId): Notification
    {
        return DB::transaction(function () use ($data, $correlationId): Notification {
            $notification = $this->notificationRepository->createWithRecipients($data, $correlationId);

            $this->idempotencyService->remember($data->idempotencyKey, $notification->id);

            $queue = $data->priority->queueName();

            foreach ($this->notificationRepository->getQueuedRecipients($notification) as $recipient) {
                SendNotificationRecipientJob::dispatch($recipient->id)
                    ->onQueue($queue);

                Log::info('notification.recipient.enqueued', [
                    'correlation_id' => $correlationId,
                    'notification_id' => $notification->id,
                    'recipient_record_id' => $recipient->id,
                    'queue' => $queue,
                ]);
            }

            return $notification->load('recipients');
        });
    }
}
