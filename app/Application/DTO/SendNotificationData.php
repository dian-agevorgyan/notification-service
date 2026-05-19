<?php

declare(strict_types=1);

namespace App\Application\DTO;

use App\Domain\Enums\NotificationChannel;
use App\Domain\Enums\NotificationPriority;

final readonly class SendNotificationData
{
    /**
     * @param  list<string>  $recipientIds
     */
    public function __construct(
        public NotificationChannel $channel,
        public string $message,
        public array $recipientIds,
        public NotificationPriority $priority,
        public string $idempotencyKey,
    ) {}
}
