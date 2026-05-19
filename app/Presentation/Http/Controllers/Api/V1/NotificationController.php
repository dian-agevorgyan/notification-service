<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers\Api\V1;

use App\Application\Actions\EnqueueNotificationAction;
use App\Application\DTO\SendNotificationData;
use App\Domain\Contracts\NotificationRepositoryInterface;
use App\Domain\Enums\NotificationChannel;
use App\Domain\Enums\NotificationPriority;
use App\Domain\Enums\NotificationStatus;
use App\Presentation\Http\Controllers\Controller;
use App\Presentation\Http\Requests\SendNotificationRequest;
use App\Presentation\Http\Resources\NotificationResource;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Notifications', weight: 1)]
final class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notificationRepository,
        private readonly EnqueueNotificationAction $enqueueNotificationAction,
    ) {}

    /**
     * Enqueue bulk notification delivery.
     *
     * @operationId sendNotification
     */
    public function send(SendNotificationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $data = new SendNotificationData(
            channel: NotificationChannel::from($validated['channel']),
            message: $validated['message'],
            recipientIds: $validated['recipient_ids'],
            priority: NotificationPriority::from($validated['priority']),
            idempotencyKey: $validated['idempotency_key'],
        );

        $notification = $this->enqueueNotificationAction->execute(
            $data,
            (string) $request->attributes->get('correlation_id'),
        );

        return (new NotificationResource($notification))
            ->response()
            ->setStatusCode(202);
    }

    /**
     * Get notification by UUID.
     */
    public function show(string $id): NotificationResource|JsonResponse
    {
        $notification = $this->notificationRepository->findById($id);

        if ($notification === null) {
            return response()->json(['message' => 'Notification not found.'], 404);
        }

        return new NotificationResource($notification);
    }

    /**
     * List notifications for a recipient (user) with optional status filter.
     */
    #[QueryParameter('status', description: 'Filter by recipient status: queued, processing, sent, failed', required: false)]
    #[QueryParameter('per_page', description: 'Items per page (max 100)', required: false, type: 'integer', default: 15)]
    #[QueryParameter('page', description: 'Page number', required: false, type: 'integer', default: 1)]
    public function indexForUser(Request $request, string $userId): AnonymousResourceCollection
    {
        $status = $request->query('status')
            ? NotificationStatus::from($request->query('status'))
            : null;

        $perPage = min((int) $request->query('per_page', 15), 100);

        $paginator = $this->notificationRepository->paginateForRecipient(
            $userId,
            $status,
            $perPage,
        );

        return NotificationResource::collection($paginator);
    }
}
