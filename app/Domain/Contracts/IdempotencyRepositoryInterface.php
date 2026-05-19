<?php

declare(strict_types=1);

namespace App\Domain\Contracts;

interface IdempotencyRepositoryInterface
{
    public function exists(string $key): bool;

    public function store(string $key, string $notificationId, int $ttlSeconds): void;

    public function findNotificationId(string $key): ?string;
}
