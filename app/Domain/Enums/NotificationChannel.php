<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum NotificationChannel: string
{
    case Sms = 'sms';
    case Email = 'email';
}
