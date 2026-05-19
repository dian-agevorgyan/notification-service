<?php

declare(strict_types=1);

namespace App\Domain\Contracts;

use App\Domain\Enums\NotificationChannel;

interface NotificationProviderInterface
{
    public function supports(NotificationChannel $channel): bool;

    /**
     * @throws \App\Domain\Exceptions\ProviderException
     */
    public function send(string $recipientId, string $message): void;
}
