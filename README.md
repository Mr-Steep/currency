# Currency Module (Symfony)

Модуль отвечает за хранение курсов валют, их автоматическое обновление из FreeCurrencyAPI и конвертацию цен между валютами. Ниже — краткий старт и полезные ссылки.

## Возможности
- хранение курсов в таблице `currency_rates` c базовой валютой `USD`;
- загрузка актуальных курсов из [freecurrencyapi.com](https://freecurrencyapi.com/) с периодичностью раз в сутки (или вручную через консоль);
- CRUD-страница в админ‑панели для управления списком валют (предустановлены `USD`, `EUR`, `RUB`);
- сервис `App\Service\CurrencyConverter` для программной конвертации (`$converter->convert(123.0, 'USD', 'RUB');`).

## Требования
- PHP 8.2+
- Composer
- PostgreSQL 16 (локально или в Docker)
- API‑ключ FreeCurrencyAPI (бесплатный тариф подходит)

## Быстрый старт

1. **Склонируйте проект и установите зависимости**
   ```bash
   composer install
   ```

2. **Настройте переменные окружения**
   ```bash
   cp .env .env.local
   echo "FREECURRENCY_API_KEY=ваш_ключ" >> .env.local
   # при необходимости дополните DATABASE_URL
   ```

3. **Запустите миграции**
   ```bash
   php bin/console doctrine:migrations:migrate
   ```

4. **Получите курсы (по желанию)**
   ```bash
   php bin/console app:currency:rates:update
   ```

5. **Откройте админку** — `http://localhost:8080/admin` (по умолчанию). Страница `Currencies` позволяет добавлять допустимые ISO‑коды (подсказка отображается сверху), `Currency Rates` показывает сохранённые курсы.

## Работа через Docker

Репозиторий уже содержит `compose.yaml`. Для запуска:

```bash
docker compose up --build -d
docker compose exec app php bin/console doctrine:migrations:migrate
```

Полные детали: `docs/docker.md`.

## Дополнительные материалы
- описание модуля и админки: `docs/currency-module.md`
- сервис конвертации: `src/Service/CurrencyConverter.php`
- синхронизация курсов: `src/Service/CurrencyRateSynchronizer.php`
- HTTP‑клиент FreeCurrencyAPI: `src/Service/FreeCurrencyApiClient.php`

## Отладка и тесты
- проверка курсов: `php bin/console doctrine:query:sql "SELECT * FROM currency_rates"`
- ручной запуск синхронизации: `php bin/console app:currency:rates:update`
- по необходимости допишите свои тесты (`phpunit`) — фреймворк подключён через Symfony.

## Поддержка
Если получили ошибку `FreeCurrencyAPI responded with HTTP 422`, проверьте:
- корректность кода валюты (разрешённые значения указаны в подсказке админки и параметрах `app.currency.allowed_codes`);
- активность и ограничения вашего API‑ключа.
