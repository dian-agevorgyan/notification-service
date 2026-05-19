<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers\Email;

use App\Domain\Contracts\NotificationProviderInterface;
use App\Domain\Enums\NotificationChannel;
use App\Domain\Exceptions\ProviderException;
use Illuminate\Support\Facades\Log;

class EmailProviderMock implements NotificationProviderInterface
{
    public function supports(NotificationChannel $channel): bool
    {
        return $channel === NotificationChannel::Email;
    }

    public function send(string $recipientId, string $message): void
    {
        usleep((int) config('notifications.providers.email.latency_ms', 30) * 1000);

        $failureRate = (float) config('notifications.providers.email.failure_rate', 0.12);
        $permanentRate = (float) config('notifications.providers.email.permanent_failure_rate', 0.03);

        $roll = random_int(1, 10000) / 10000;

        if ($roll < $permanentRate) {
            Log::warning('email.provider.permanent_failure', ['recipient_id' => $recipientId]);

            throw ProviderException::permanent('Email provider blocked recipient.');
        }

        if ($roll < $failureRate) {
            Log::warning('email.provider.transient_failure', ['recipient_id' => $recipientId]);

            throw ProviderException::transient('Email provider rate limited request.');
        }

        Log::info('email.provider.sent', [
            'recipient_id' => $recipientId,
            'message_length' => strlen($message),
        ]);
    }
}
