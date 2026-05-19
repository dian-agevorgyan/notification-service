<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Models;

use App\Domain\Enums\NotificationChannel;
use App\Domain\Enums\NotificationPriority;
use App\Domain\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property NotificationChannel $channel
 * @property string $message
 * @property NotificationPriority $priority
 * @property NotificationStatus $status
 * @property string $idempotency_key
 * @property string $correlation_id
 * @property string|null $failure_reason
 */
class Notification extends Model
{
    /** @use HasFactory<\Database\Factories\NotificationFactory> */
    use HasFactory;
    use HasUuids;

    protected static function newFactory(): \Database\Factories\NotificationFactory
    {
        return \Database\Factories\NotificationFactory::new();
    }

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'channel',
        'message',
        'priority',
        'status',
        'idempotency_key',
        'correlation_id',
        'failure_reason',
    ];

    protected $casts = [
        'channel' => NotificationChannel::class,
        'priority' => NotificationPriority::class,
        'status' => NotificationStatus::class,
    ];

    /**
     * @return HasMany<NotificationRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(NotificationRecipient::class);
    }
}
