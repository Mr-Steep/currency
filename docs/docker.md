# Запуск в Docker

## Предпосылки

- Docker и Docker Compose
- Свободный порт `8080` для веб-интерфейса и `5432` при пробросе БД (можно изменить через переменные)

## Первая сборка и запуск

```bash
docker compose up --build
```

Команда поднимет три контейнера:

- `database` — PostgreSQL 16 c хранимым томом `database_data`
- `app` — PHP-FPM (Symfony) со сборкой расширений и автоматической установкой зависимостей
- `nginx` — веб-сервер, проброшенный на `localhost:8080`

После первого запуска зависимости автоматически установятся, а кэш и логи будут храниться в отдельном томе `symfony-var`, что избегает конфликтов прав доступа с локальной файловой системой.

## Полезные переменные окружения

| Переменная | Назначение | Значение по умолчанию |
|------------|------------|-----------------------|
| `APP_ENV` | окружение Symfony | `dev` |
| `APP_SECRET` | секрет приложения | `insecure_dev_secret` |
| `APP_PORT` | внешний порт nginx | `8080` |
| `DOCKER_DATABASE_URL` | строка подключения Doctrine внутри контейнера | `postgresql://app:postgres@database:5432/app?serverVersion=16&charset=utf8` |
| `POSTGRES_DB` | название базы | `app` |
| `POSTGRES_USER` | пользователь PostgreSQL | `app` |
| `POSTGRES_PASSWORD` | пароль PostgreSQL | `postgres` |
| `FORWARD_DB_PORT` | внешний порт БД | `5432` |

Можно определить значения в `.env` файле или экспортировать перед запуском `docker compose`.

## Частые операции

- Остановить и удалить контейнеры с томами (кроме БД): `docker compose down`
- Остановить и очистить все тома (включая БД): `docker compose down -v`
- Выполнить команду в контейнере PHP: `docker compose exec app bash`
- Запустить миграции: `docker compose exec app php bin/console doctrine:migrations:migrate`
