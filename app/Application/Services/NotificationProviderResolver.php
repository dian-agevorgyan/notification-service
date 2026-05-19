<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\Contracts\NotificationProviderInterface;
use App\Domain\Enums\NotificationChannel;
use InvalidArgumentException;

final class NotificationProviderResolver
{
    /**
     * @param  iterable<NotificationProviderInterface>  $providers
     */
    public function __construct(
        private readonly iterable $providers,
    ) {}

    public function resolve(NotificationChannel $channel): NotificationProviderInterface
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($channel)) {
                return $provider;
            }
        }

        throw new InvalidArgumentException("No provider registered for channel [{$channel->value}].");
    }
}
