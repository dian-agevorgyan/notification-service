<?php

declare(strict_types=1);

namespace App\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class NotificationRecipientFailed
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly string $notificationId,
        public readonly string $recipientRecordId,
        public readonly string $correlationId,
        public readonly string $reason,
        public readonly bool $movedToDeadLetter,
    ) {}
}
