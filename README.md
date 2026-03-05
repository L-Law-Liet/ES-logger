# Log Service

Микросервис для сбора и индексирования логов в Elasticsearch с использованием Symfony и RabbitMQ.

## Требования

- Docker и Docker Compose
- PHP 8.2+ (для локальной разработки)
- Composer (для локальной разработки)

## Быстрый старт

### 1. Клонирование и настройка

```bash
# Копирование конфигурации
cp .env.example .env

# Запуск всех сервисов
docker-compose up -d --build
```

### 2. Установка зависимостей (внутри контейнера)

```bash
docker-compose exec app composer install
```

### 3. Проверка работоспособности

```bash
# Health check
curl http://localhost:8080/api/logs/health
```

## Архитектура

```
┌──────────────┐     ┌──────────────┐     ┌──────────────┐
│   Producer   │────>│   RabbitMQ   │────>│   Consumer   │
│  (Agents)    │     │    Queue     │     │  (Handler)   │
└──────────────┘     └──────────────┘     └──────┬───────┘
                                                 │
                                                 v
                                          ┌──────────────┐
                                          │ Elasticsearch│
                                          │   (Logs)     │
                                          └──────┬───────┘
                                                 │
                                                 v
                                          ┌──────────────┐
                                          │  Search API  │
                                          └──────────────┘
```

## API Endpoints

### Search Logs

**GET/POST** `/api/logs/search`

Параметры запроса:

| Параметр    | Тип    | Описание                                           |
|-------------|--------|---------------------------------------------------|
| service     | string | Фильтр по имени сервиса                           |
| level       | string | Уровень лога (error, warning, info, debug и т.д.) |
| from        | string | Начало временного диапазона (ISO 8601)            |
| to          | string | Конец временного диапазона (ISO 8601)             |
| message     | string | Поиск по тексту сообщения                         |
| trace_id    | string | Фильтр по trace ID                                |
| sort_by     | string | Поле сортировки (timestamp, level, service)       |
| sort_order  | string | Направление (asc, desc)                           |
| limit       | int    | Количество результатов (1-1000, по умолчанию 100) |
| offset      | int    | Смещение для пагинации                            |

### Health Check

**GET** `/api/logs/health`

## Примеры запросов

### Поиск логов по сервису

```bash
curl -X GET "http://localhost:8080/api/logs/search?service=auth-service&level=error"
```

### Поиск с временным диапазоном

```bash
curl -X GET "http://localhost:8080/api/logs/search?\
from=2026-02-01T00:00:00Z&\
to=2026-02-28T23:59:59Z&\
level=warning"
```

### Поиск по trace ID

```bash
curl -X GET "http://localhost:8080/api/logs/search?trace_id=abc-123-xyz"
```

### POST запрос с JSON

```bash
curl -X POST "http://localhost:8080/api/logs/search" \
  -H "Content-Type: application/json" \
  -d '{
    "service": "payment-service",
    "level": "error",
    "from": "2026-02-20T00:00:00Z",
    "to": "2026-02-27T23:59:59Z",
    "sort_by": "timestamp",
    "sort_order": "desc",
    "limit": 50
  }'
```

### Пример ответа

```json
{
  "success": true,
  "data": {
    "logs": [
      {
        "_id": "abc123",
        "_index": "logs-auth-service-2026.02.26",
        "timestamp": "2026-02-26T10:30:00+00:00",
        "level": "error",
        "service": "auth-service",
        "message": "Authentication failed for user",
        "context": {
          "user_id": 12345,
          "ip": "192.168.1.1"
        },
        "trace_id": "trace-abc-123",
        "batch_id": "batch-xyz-789"
      }
    ],
    "total": 1,
    "limit": 100,
    "offset": 0
  }
}
```

## Структура сообщения RabbitMQ

```json
{
  "batch_id": "batch-unique-id",
  "log": {
    "timestamp": "2026-02-26T10:30:00+00:00",
    "level": "error",
    "service": "auth-service",
    "message": "Authentication failed",
    "context": {
      "user_id": 123
    },
    "trace_id": "trace-abc-123"
  },
  "published_at": "2026-02-26T10:30:05+00:00",
  "retry_count": 0,
  "metadata": {}
}
```

## Управление Consumer

```bash
# Запуск consumer
docker-compose exec app php bin/console messenger:consume async -vv

# Просмотр failed сообщений
docker-compose exec app php bin/console messenger:failed:show

# Retry failed сообщений
docker-compose exec app php bin/console messenger:failed:retry
```

## Elasticsearch Indices

Логи индексируются по шаблону: `logs-{service}-{date}`

Примеры:
- `logs-auth-service-2026.02.26`
- `logs-payment-service-2026.02.26`

### Маппинг полей

| Поле       | Тип     | Описание                    |
|------------|---------|----------------------------|
| timestamp  | date    | Время события              |
| level      | keyword | Уровень логирования        |
| service    | keyword | Имя сервиса                |
| message    | text    | Текст сообщения            |
| context    | object  | Дополнительный контекст    |
| trace_id   | keyword | ID трассировки             |
| batch_id   | keyword | ID пакета                  |
| indexed_at | date    | Время индексации           |

## Конфигурация

### Переменные окружения

| Переменная              | По умолчанию | Описание                |
|------------------------|--------------|------------------------|
| APP_ENV                | dev          | Окружение              |
| RABBITMQ_HOST          | rabbitmq     | Хост RabbitMQ          |
| RABBITMQ_PORT          | 5672         | Порт RabbitMQ          |
| RABBITMQ_USER          | guest        | Пользователь RabbitMQ  |
| RABBITMQ_PASSWORD      | guest        | Пароль RabbitMQ        |
| ELASTICSEARCH_HOST     | elasticsearch| Хост Elasticsearch     |
| ELASTICSEARCH_PORT     | 9200         | Порт Elasticsearch     |
| LOG_MESSAGE_MAX_RETRIES| 3            | Макс. кол-во retry     |

## Тестирование

```bash
# Все тесты
docker-compose exec app vendor/bin/phpunit

# Только Unit тесты
docker-compose exec app vendor/bin/phpunit --testsuite=Unit

# Только Integration тесты
docker-compose exec app vendor/bin/phpunit --testsuite=Integration
```

## Мониторинг

### RabbitMQ Management UI
http://localhost:15672 (guest/guest)

### Kibana
http://localhost:5601

### Elasticsearch
http://localhost:9200

## Troubleshooting

### Consumer не обрабатывает сообщения

```bash
# Проверить статус очередей
docker-compose exec rabbitmq rabbitmqctl list_queues

# Перезапустить consumer
docker-compose restart consumer
```

### Elasticsearch недоступен

```bash
# Проверить здоровье кластера
curl http://localhost:9200/_cluster/health

# Проверить логи
docker-compose logs elasticsearch
```

## Разработка

### Локальный запуск без Docker

```bash
# Установка зависимостей
composer install

# Запуск dev-сервера
symfony server:start

# Запуск consumer
php bin/console messenger:consume async -vv
```
