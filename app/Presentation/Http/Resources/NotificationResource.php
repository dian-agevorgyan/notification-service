<?php

declare(strict_types=1);

namespace App\Presentation\Http\Resources;

use App\Infrastructure\Persistence\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Notification
 */
final class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'channel' => $this->channel->value,
            'message' => $this->message,
            'priority' => $this->priority->value,
            'status' => $this->status->value,
            'idempotency_key' => $this->idempotency_key,
            'correlation_id' => $this->correlation_id,
            'failure_reason' => $this->failure_reason,
            'recipients' => NotificationRecipientResource::collection(
                $this->whenLoaded('recipients'),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
