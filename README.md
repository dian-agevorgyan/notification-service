# Notification Service

Production-oriented notification microservice built with **Laravel 11**, **PostgreSQL**, **Redis**, **RabbitMQ**, and **Laravel Horizon**.

The codebase follows **Clean Architecture** principles with explicit layers:

| Layer | Responsibility |
|-------|----------------|
| **Domain** | Enums, contracts, domain events, exceptions |
| **Application** | DTOs, actions, orchestration services |
| **Infrastructure** | Eloquent, repositories, queue jobs, provider mocks |
| **Presentation** | HTTP controllers, requests, resources, middleware |

## Features

- Bulk async SMS/Email dispatch with priority queues (`high`, `normal`, `low`)
- Delivery statuses: `queued`, `processing`, `sent`, `failed`
- Idempotency via DB + cache lock (duplicate `idempotency_key` safe)
- At-least-once delivery with retries, exponential backoff, dead-letter queue
- Provider abstraction with configurable mock failure rates
- Correlation IDs (`X-Correlation-ID`) and structured logging context
- Rate limiting on send endpoint
- Health check: `GET /api/v1/health`
- OpenAPI docs via [Scramble](https://scramble.dedoc.co/): `/docs/api` — см. [`docs/API.md`](docs/API.md) и Postman в `postman/`

## Architecture

```mermaid
sequenceDiagram
    participant Client
    participant API as Presentation API
    participant App as EnqueueNotificationAction
    participant DB as PostgreSQL
    participant Q as Redis/RabbitMQ
    participant W as Horizon/Worker
    participant P as Provider Mock

    Client->>API: POST /notifications/send
    API->>App: SendNotificationData + correlation_id
    App->>DB: notification + recipients + idempotency
    App->>Q: SendNotificationRecipientJob (priority queue)
    API-->>Client: 202 Accepted

    Q->>W: consume job
    W->>P: send(recipient, message)
    P-->>W: success / transient / permanent
    W->>DB: update status (+ DLQ on permanent failure)
```

## Quick Start (Docker)

```bash
cp .env.example .env
docker compose up --build -d
docker compose exec app php artisan key:generate
```

| Service | URL / Port |
|---------|------------|
| API | http://localhost:8080 |
| Horizon | http://localhost:8080/horizon |
| RabbitMQ UI | http://localhost:15673 (guest/guest) |
| PostgreSQL | localhost:5433 |

### RabbitMQ profile (optional workers)

```bash
docker compose --profile rabbitmq up -d
# Set QUEUE_CONNECTION=rabbitmq in .env
```

Default stack uses **Redis queues + Horizon** (Horizon requires Redis). RabbitMQ is pre-wired in `config/queue.php` for production-style deployments.

## API Documentation

| Resource | Link |
|----------|------|
| **Testing guide (RU)** | [`docs/API.md`](docs/API.md) |
| **Swagger UI** | http://localhost:8080/docs/api |
| **OpenAPI JSON** | http://localhost:8080/docs/api.json |
| **Postman collection** | [`postman/Notification-Service.postman_collection.json`](postman/Notification-Service.postman_collection.json) |
| **Postman environment** | [`postman/Local.postman_environment.json`](postman/Local.postman_environment.json) |

## API

### Send notification

```http
POST /api/v1/notifications/send
Content-Type: application/json
X-Correlation-ID: optional-uuid

{
  "channel": "email",
  "message": "Your order has shipped",
  "recipient_ids": ["user-1", "user-2"],
  "priority": "high",
  "idempotency_key": "order-42-shipped-v1"
}
```

**Response:** `202 Accepted`

### User notification history

```http
GET /api/v1/users/{id}/notifications?status=sent&per_page=15
```

### Notification details

```http
GET /api/v1/notifications/{uuid}
```

### Health

```http
GET /api/v1/health
```

## Environment Variables

See [`.env.example`](.env.example) for the full list. Key variables:

| Variable | Description |
|----------|-------------|
| `QUEUE_CONNECTION` | `redis` (Horizon) or `rabbitmq` |
| `NOTIFICATION_IDEMPOTENCY_TTL` | Idempotency record TTL (seconds) |
| `SMS_FAILURE_RATE` / `EMAIL_FAILURE_RATE` | Mock transient failure probability |
| `RATE_LIMIT_NOTIFICATIONS` | Send endpoint limit per minute per IP |

## Queues & Priorities

| Priority | Queue name |
|----------|------------|
| high | `notifications-high` |
| normal | `notifications-normal` |
| low | `notifications-low` |
| dead letter | `notifications-dead-letter` |

Horizon supervisors are configured in [`config/horizon.php`](config/horizon.php).

## Testing

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan test
# or
./vendor/bin/pest
```

Coverage includes enqueue, processing, retries, idempotency, and API endpoints.

## Local Development (without Docker)

```bash
composer install
php artisan migrate
php artisan horizon
php artisan serve
```

## Project Structure

```
app/
  Domain/           # Enums, contracts, events, exceptions
  Application/      # DTOs, actions, services
  Infrastructure/   # Persistence, providers, queue jobs
  Presentation/     # HTTP layer
config/
  notifications.php
  horizon.php
database/migrations/
docker/
tests/
  Feature/
  Integration/
```

## License

MIT
