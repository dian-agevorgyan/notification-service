<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue\Jobs;

use App\Infrastructure\Persistence\Models\NotificationRecipient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

final class DeadLetterNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $recipientRecordId,
        public readonly string $reason,
    ) {}

    public function handle(): void
    {
        $recipient = NotificationRecipient::query()
            ->with('notification')
            ->find($this->recipientRecordId);

        if ($recipient === null) {
            return;
        }

        Log::critical('notification.dead_letter', [
            'correlation_id' => $recipient->notification->correlation_id,
            'notification_id' => $recipient->notification_id,
            'recipient_record_id' => $recipient->id,
            'recipient_id' => $recipient->recipient_id,
            'reason' => $this->reason,
            'attempts' => $recipient->attempts,
        ]);
    }
}
