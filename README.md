# Notification Service

Тестовое задание: небольшой сервис уведомлений на Laravel.

## Стек

- PHP 8.2+
- Laravel 12
- PostgreSQL
- Laravel Queue на database driver
- PHPUnit, PHPStan/Larastan level 5, Pint
- Docker Compose

## Запуск

```bash
make setup
```

После запуска API доступно на:

```text
http://localhost:8000/api
```

Для ручной проверки можно создать тестового пользователя:

```bash
make seed
```

Основные команды:

```bash
make up
make down
make logs
make shell
make migrate
make test
make check
make format
```

## Проверки

```bash
make check
```

Команда запускает Pint в check-режиме, PHPStan и PHPUnit.

## API

Создание уведомления:

```http
POST /api/notifications
```

```json
{
  "user_id": 1,
  "message": "Показ квартиры завтра в 12:00",
  "channel": "email"
}
```

Статус уведомления:

```http
GET /api/notifications/{notification}/status
```

История уведомлений пользователя:

```http
GET /api/users/{user}/notifications?status=sent&channel=telegram
```

Поддерживаемые каналы:

- `email`
- `telegram`

Статусы уведомлений:

- `processing`
- `sent`
- `error`

## Отчёты

Генерация отчёта по уведомлениям пользователя:

```http
POST /api/users/{user}/notification-reports
```

```json
{
  "date_from": "2026-05-01",
  "date_to": "2026-05-31"
}
```

Проверка статуса:

```http
GET /api/notification-reports/{report}
```

Скачивание готового файла:

```http
GET /api/notification-reports/{report}/download
```

Файл сохраняется на `local` disk в `storage/app/private/notification-reports`.

## Архитектура

Основная логика разнесена по слоям:

```text
Controller -> FormRequest -> Service -> Job -> ChannelDriver
```

Уведомление создаётся в статусе `processing`, после этого ставится `SendNotificationJob`.
Если отправка прошла успешно, статус меняется на `sent`. Если канал выбрасывает исключение,
Laravel Queue делает повторные попытки. После исчерпания попыток job переводит уведомление
в `error` и сохраняет текст ошибки.

Каналы отправки подключены через `NotificationChannelDriver`. Сейчас есть заглушки для
`email` и `telegram`. Новый канал добавляется новым драйвером и записью в
`config/notifications.php`.

Для зависших `processing` уведомлений добавлена простая сверка: команда
`notifications:requeue-stale` повторно ставит старые записи в очередь. В Docker Compose
она запускается через scheduler каждые 5 минут с `withoutOverlapping()`. Для тестового
проекта этого достаточно, в production я бы делал transactional outbox.

Отчёты генерируются отдельной job. Файл сначала пишется во временный путь, затем
перемещается в итоговый JSON. Если генерация падает после всех попыток, отчёт получает
статус `error`.

## Что улучшил бы в production

- transactional outbox вместо периодической сверки;
- Redis/RabbitMQ/SQS вместо database queue;
- авторизация API и rate limiting;
- идемпотентность отправки во внешние каналы;
- метрики, structured logs и алерты по ошибкам доставки.
