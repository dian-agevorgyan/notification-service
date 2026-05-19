# Notification Service — API для тестирования

**Base URL (Docker):** `http://localhost:8080`  
**Префикс API:** `/api/v1`

> **Permission denied на `/docs/api`?** Перезапустите контейнеры после обновления entrypoint, или выполните:
> `docker compose exec -u root app chown -R www-data:www-data storage bootstrap/cache`

---

## Swagger / OpenAPI

| Ресурс | URL |
|--------|-----|
| **Swagger UI (интерактивно)** | http://localhost:8080/docs/api |
| **OpenAPI JSON (импорт)** | http://localhost:8080/docs/api.json |

> Документация генерируется автоматически из кода ([Scramble](https://scramble.dedoc.co/)).  
> Экспорт в файл: `php artisan scramble:export` → `docs/openapi.json`

---

## Postman

Импортируйте файлы из папки `postman/`:

1. **Collection:** `postman/Notification-Service.postman_collection.json`
2. **Environment:** `postman/Local.postman_environment.json`

В Postman: **Import** → выберите оба файла → активируйте environment **Local**.

---

## Общие заголовки

| Header | Обязательный | Описание |
|--------|--------------|----------|
| `Accept` | рекомендуется | `application/json` |
| `Content-Type` | для POST | `application/json` |
| `X-Correlation-ID` | нет | UUID запроса; если не передан — генерируется сервером. Возвращается в ответе. |

---

## Endpoints

### 1. Health Check

```http
GET /api/v1/health
```

**Ответ 200** — сервис здоров:

```json
{
  "status": "ok",
  "checks": {
    "database": true,
    "cache": true,
    "queue": true
  },
  "timestamp": "2026-05-19T12:00:00+00:00"
}
```

**Ответ 503** — `status: "degraded"`, один из checks = `false`.

---

### 2. Отправить уведомления (массово)

```http
POST /api/v1/notifications/send
```

**Rate limit:** 120 запросов/мин на IP.

#### Тело запроса

| Поле | Тип | Обязательное | Описание |
|------|-----|--------------|----------|
| `channel` | string | да | `sms` \| `email` |
| `message` | string | да | Текст (1–5000 символов) |
| `recipient_ids` | string[] | да | ID получателей (1–1000) |
| `priority` | string | да | `high` \| `normal` \| `low` |
| `idempotency_key` | string | да | Уникальный ключ запроса (до 255 символов) |

#### Пример

```bash
curl -X POST http://localhost:8080/api/v1/notifications/send \
  -H "Content-Type: application/json" \
  -H "X-Correlation-ID: demo-corr-001" \
  -d '{
    "channel": "email",
    "message": "Your order has shipped",
    "recipient_ids": ["user-1", "user-2"],
    "priority": "high",
    "idempotency_key": "order-42-shipped-v1"
  }'
```

#### Ответ `202 Accepted`

```json
{
  "data": {
    "id": "9f3c2b1a-....",
    "channel": "email",
    "message": "Your order has shipped",
    "priority": "high",
    "status": "queued",
    "idempotency_key": "order-42-shipped-v1",
    "correlation_id": "demo-corr-001",
    "failure_reason": null,
    "recipients": [
      {
        "id": "...",
        "recipient_id": "user-1",
        "status": "queued",
        "attempts": 0,
        "failure_reason": null,
        "sent_at": null
      }
    ],
    "created_at": "2026-05-19T12:00:00+00:00",
    "updated_at": "2026-05-19T12:00:00+00:00"
  }
}
```

#### Очереди по приоритету

| priority | Queue |
|----------|-------|
| high | `notifications-high` |
| normal | `notifications-normal` |
| low | `notifications-low` |

> Для доставки должен работать **Horizon** (`docker compose up` поднимает сервис `horizon`).

#### Idempotency

Повторный POST с тем же `idempotency_key` → **тот же** `data.id`, новых записей в БД нет.

#### Ошибки

| Код | Причина |
|-----|---------|
| `422` | Ошибка валидации |
| `429` | Rate limit |
| `409` | Конфликт idempotency (редкий race) |

---

### 3. Получить уведомление по ID

```http
GET /api/v1/notifications/{uuid}
```

#### Пример

```bash
curl http://localhost:8080/api/v1/notifications/9f3c2b1a-xxxx-xxxx-xxxx-xxxxxxxxxxxx
```

#### Ответ `200`

Структура как в `data` при send.

#### Ответ `404`

```json
{ "message": "Notification not found." }
```

---

### 4. История уведомлений пользователя

```http
GET /api/v1/users/{userId}/notifications
```

#### Query parameters

| Параметр | Тип | По умолчанию | Описание |
|----------|-----|--------------|----------|
| `status` | string | — | Фильтр: `queued`, `processing`, `sent`, `failed` |
| `per_page` | int | 15 | Размер страницы (макс. 100) |
| `page` | int | 1 | Номер страницы |

#### Пример

```bash
curl "http://localhost:8080/api/v1/users/user-1/notifications?status=sent&per_page=10"
```

#### Ответ `200` (пагинация Laravel Resource)

```json
{
  "data": [ { "...": "notification object" } ],
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "meta": { "current_page": 1, "per_page": 10, "total": 1 }
}
```

---

## Статусы доставки

| Статус | Описание |
|--------|----------|
| `queued` | В очереди |
| `processing` | Отправляется провайдеру |
| `sent` | Успешно доставлено |
| `failed` | Постоянная ошибка (→ dead letter queue) |

---

## Сценарий end-to-end теста

1. `GET /api/v1/health` → `200 ok`
2. `POST /api/v1/notifications/send` → сохранить `data.id`
3. Подождать 2–5 сек (Horizon обрабатывает очередь)
4. `GET /api/v1/notifications/{id}` → `status: sent`, recipients[].status: `sent`
5. `GET /api/v1/users/user-1/notifications` → уведомление в списке
6. Повторить POST из шага 2 с тем же `idempotency_key` → тот же `id`

---

## Horizon (мониторинг очередей)

http://localhost:8080/horizon

---

## Переменные окружения для mock-провайдеров

В Docker по умолчанию `SMS_FAILURE_RATE=0` и `EMAIL_FAILURE_RATE=0` (стабильная доставка).

Для теста retry/DLQ:

```env
SMS_FAILURE_RATE=0.5
EMAIL_PERMANENT_FAILURE_RATE=0.1
```
