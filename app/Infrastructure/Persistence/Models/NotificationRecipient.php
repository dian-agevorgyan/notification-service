<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Models;

use App\Domain\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $notification_id
 * @property string $recipient_id
 * @property NotificationStatus $status
 * @property int $attempts
 * @property string|null $failure_reason
 * @property \Illuminate\Support\Carbon|null $sent_at
 */
class NotificationRecipient extends Model
{
    /** @use HasFactory<\Database\Factories\NotificationRecipientFactory> */
    use HasFactory;
    use HasUuids;

    protected static function newFactory(): \Database\Factories\NotificationRecipientFactory
    {
        return \Database\Factories\NotificationRecipientFactory::new();
    }

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'notification_id',
        'recipient_id',
        'status',
        'attempts',
        'failure_reason',
        'sent_at',
    ];

    protected $casts = [
        'status' => NotificationStatus::class,
        'sent_at' => 'datetime',
        'attempts' => 'integer',
    ];

    /**
     * @return BelongsTo<Notification, $this>
     */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }
}
