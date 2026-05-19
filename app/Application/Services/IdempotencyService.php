<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Domain\Exceptions\IdempotencyConflictException;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;

final class IdempotencyService
{
    private const LOCK_SECONDS = 30;

    public function __construct(
        private readonly IdempotencyRepositoryInterface $idempotencyRepository,
    ) {}

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function execute(string $key, callable $callback): mixed
    {
        $existingId = $this->idempotencyRepository->findNotificationId($key);
        if ($existingId !== null) {
            throw new IdempotencyConflictException($existingId);
        }

        $lock = Cache::lock("idempotency:{$key}", self::LOCK_SECONDS);

        return $lock->block(self::LOCK_SECONDS, function () use ($key, $callback): mixed {
            $existingId = $this->idempotencyRepository->findNotificationId($key);
            if ($existingId !== null) {
                throw new IdempotencyConflictException($existingId);
            }

            return $callback();
        });
    }

    public function remember(string $key, string $notificationId): void
    {
        $ttl = (int) config('notifications.idempotency_ttl_seconds', 86400);
        $this->idempotencyRepository->store($key, $notificationId, $ttl);
    }
}
