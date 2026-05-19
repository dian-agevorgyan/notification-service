<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Infrastructure\Persistence\Models\IdempotencyKey;
use Illuminate\Support\Facades\Cache;

final class EloquentIdempotencyRepository implements IdempotencyRepositoryInterface
{
    public function exists(string $key): bool
    {
        return $this->findNotificationId($key) !== null;
    }

    public function store(string $key, string $notificationId, int $ttlSeconds): void
    {
        IdempotencyKey::query()->updateOrCreate(
            ['key' => $key],
            [
                'notification_id' => $notificationId,
                'expires_at' => now()->addSeconds($ttlSeconds),
            ],
        );

        Cache::put(
            $this->cacheKey($key),
            $notificationId,
            $ttlSeconds,
        );
    }

    public function findNotificationId(string $key): ?string
    {
        $cached = Cache::get($this->cacheKey($key));
        if (is_string($cached)) {
            return $cached;
        }

        $record = IdempotencyKey::query()
            ->where('key', $key)
            ->where('expires_at', '>', now())
            ->first();

        return $record?->notification_id;
    }

    private function cacheKey(string $key): string
    {
        return "idempotency:key:{$key}";
    }
}
