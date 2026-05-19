<?php

declare(strict_types=1);

namespace App\Domain\Contracts;

use App\Application\DTO\SendNotificationData;
use App\Domain\Enums\NotificationStatus;
use App\Infrastructure\Persistence\Models\Notification;
use App\Infrastructure\Persistence\Models\NotificationRecipient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface NotificationRepositoryInterface
{
    public function findById(string $id): ?Notification;

    public function findByIdempotencyKey(string $key): ?Notification;

    public function createWithRecipients(SendNotificationData $data, string $correlationId): Notification;

    public function updateRecipientStatus(
        NotificationRecipient $recipient,
        NotificationStatus $status,
        ?string $failureReason = null,
    ): void;

    public function refreshAggregateStatus(Notification $notification): Notification;

    /**
     * @return LengthAwarePaginator<int, Notification>
     */
    public function paginateForRecipient(
        string $recipientId,
        ?NotificationStatus $status,
        int $perPage,
    ): LengthAwarePaginator;

    /**
     * @return Collection<int, NotificationRecipient>
     */
    public function getQueuedRecipients(Notification $notification): Collection;
}
