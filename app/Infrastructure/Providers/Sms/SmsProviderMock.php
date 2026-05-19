<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers\Sms;

use App\Domain\Contracts\NotificationProviderInterface;
use App\Domain\Enums\NotificationChannel;
use App\Domain\Exceptions\ProviderException;
use Illuminate\Support\Facades\Log;

class SmsProviderMock implements NotificationProviderInterface
{
    public function supports(NotificationChannel $channel): bool
    {
        return $channel === NotificationChannel::Sms;
    }

    public function send(string $recipientId, string $message): void
    {
        usleep((int) config('notifications.providers.sms.latency_ms', 50) * 1000);

        $failureRate = (float) config('notifications.providers.sms.failure_rate', 0.15);
        $permanentRate = (float) config('notifications.providers.sms.permanent_failure_rate', 0.05);

        $roll = random_int(1, 10000) / 10000;

        if ($roll < $permanentRate) {
            Log::warning('sms.provider.permanent_failure', ['recipient_id' => $recipientId]);

            throw ProviderException::permanent('SMS gateway rejected recipient permanently.');
        }

        if ($roll < $failureRate) {
            Log::warning('sms.provider.transient_failure', ['recipient_id' => $recipientId]);

            throw ProviderException::transient('SMS gateway timeout.');
        }

        Log::info('sms.provider.sent', [
            'recipient_id' => $recipientId,
            'message_length' => strlen($message),
        ]);
    }
}
