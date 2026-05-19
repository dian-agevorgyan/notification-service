<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\DTO\SendNotificationData;
use App\Domain\Contracts\NotificationRepositoryInterface;
use App\Domain\Enums\NotificationStatus;
use App\Infrastructure\Persistence\Models\Notification;
use App\Infrastructure\Persistence\Models\NotificationRecipient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentNotificationRepository implements NotificationRepositoryInterface
{
    public function findById(string $id): ?Notification
    {
        return Notification::query()
            ->with('recipients')
            ->find($id);
    }

    public function findByIdempotencyKey(string $key): ?Notification
    {
        return Notification::query()
            ->with('recipients')
            ->where('idempotency_key', $key)
            ->first();
    }

    public function createWithRecipients(SendNotificationData $data, string $correlationId): Notification
    {
        return DB::transaction(function () use ($data, $correlationId): Notification {
            $notification = Notification::query()->create([
                'channel' => $data->channel,
                'message' => $data->message,
                'priority' => $data->priority,
                'status' => NotificationStatus::Queued,
                'idempotency_key' => $data->idempotencyKey,
                'correlation_id' => $correlationId,
            ]);

            $recipientRows = collect($data->recipientIds)
                ->unique()
                ->values()
                ->map(fn (string $recipientId): array => [
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'notification_id' => $notification->id,
                    'recipient_id' => $recipientId,
                    'status' => NotificationStatus::Queued,
                    'attempts' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
                ->all();

            NotificationRecipient::query()->insert($recipientRows);

            return $notification->load('recipients');
        });
    }

    public function updateRecipientStatus(
        NotificationRecipient $recipient,
        NotificationStatus $status,
        ?string $failureReason = null,
    ): void {
        $recipient->update([
            'status' => $status,
            'failure_reason' => $failureReason,
            'sent_at' => $status === NotificationStatus::Sent ? now() : $recipient->sent_at,
        ]);
    }

    public function refreshAggregateStatus(Notification $notification): Notification
    {
        $notification->load('recipients');

        $statuses = $notification->recipients->pluck('status');

        $aggregate = match (true) {
            $statuses->every(fn (NotificationStatus $s) => $s === NotificationStatus::Sent) => NotificationStatus::Sent,
            $statuses->contains(NotificationStatus::Failed) && $statuses->every(
                fn (NotificationStatus $s) => $s->isTerminal()
            ) => NotificationStatus::Failed,
            $statuses->contains(NotificationStatus::Processing) => NotificationStatus::Processing,
            default => NotificationStatus::Queued,
        };

        $failureReason = $notification->recipients
            ->where('status', NotificationStatus::Failed)
            ->pluck('failure_reason')
            ->filter()
            ->first();

        $notification->update([
            'status' => $aggregate,
            'failure_reason' => $failureReason,
        ]);

        return $notification->fresh(['recipients']);
    }

    public function paginateForRecipient(
        string $recipientId,
        ?NotificationStatus $status,
        int $perPage,
    ): LengthAwarePaginator {
        return Notification::query()
            ->with('recipients')
            ->whereHas('recipients', function ($query) use ($recipientId, $status): void {
                $query->where('recipient_id', $recipientId);
                if ($status !== null) {
                    $query->where('status', $status);
                }
            })
            ->latest()
            ->paginate($perPage);
    }

    public function getQueuedRecipients(Notification $notification): Collection
    {
        return $notification->recipients()
            ->where('status', NotificationStatus::Queued)
            ->get();
    }
}
