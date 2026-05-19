<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue\Jobs;

use App\Application\Actions\ProcessNotificationRecipientAction;
use App\Domain\Exceptions\ProviderException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class SendNotificationRecipientJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries;

    /** @var list<int> */
    public array $backoff;

    public function __construct(
        public readonly string $recipientRecordId,
    ) {
        $this->tries = (int) config('notifications.retry.tries', 5);
        $this->backoff = config('notifications.retry.backoff', [10, 30, 60, 120, 300]);
    }

    public function handle(ProcessNotificationRecipientAction $action): void
    {
        $action->execute($this->recipientRecordId);
    }

    public function failed(Throwable $exception): void
    {
        if ($exception instanceof ProviderException && $exception->isPermanent) {
            return;
        }
    }
}
