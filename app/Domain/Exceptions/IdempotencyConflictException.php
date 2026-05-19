<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use RuntimeException;

final class IdempotencyConflictException extends RuntimeException
{
    public function __construct(
        public readonly string $existingNotificationId,
    ) {
        parent::__construct('Request with this idempotency key was already processed.');
    }
}
