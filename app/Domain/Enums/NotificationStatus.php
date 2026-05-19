<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum NotificationStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Sent = 'sent';
    case Failed = 'failed';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Sent, self::Failed], true);
    }
}
