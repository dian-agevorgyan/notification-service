<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use RuntimeException;

final class ProviderException extends RuntimeException
{
    public static function transient(string $message): self
    {
        return new self($message);
    }

    public static function permanent(string $message): self
    {
        $exception = new self($message);
        $exception->isPermanent = true;

        return $exception;
    }

    public bool $isPermanent = false;
}
