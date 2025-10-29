# Currency Module

## Configuration

- Set the FreeCurrencyAPI key in `.env.local`:

  ```bash
  echo "FREECURRENCY_API_KEY=your_api_key" >> .env.local
  ```

- The base currency can be adjusted via `config/services.yaml` (`app.currency.base` parameter).

## Database

Run the migrations to create the currency tables:

```bash
php bin/console doctrine:migrations:migrate
```

## Updating Rates

- Manual refresh:

  ```bash
  php bin/console app:currency:rates:update
  ```

- Automatic refresh is triggered once per day on the first HTTP request (see `App\EventSubscriber\CurrencyRateUpdateSubscriber`).

## Conversion Service

Inject `App\Service\CurrencyConverter` and call:

```php
$amountInRub = $converter->convert(123.0, 'USD', 'RUB');
```

An exception is thrown if there is no stored rate for the requested currency.

## Admin UI

- Manage the list of supported currencies under `Currencies` (add/remove ISO codes, optionally assign friendly names).
- By default the system seeds USD, EUR, and RUB; other available codes are listed atop the admin page (configurable via `app.currency.allowed_codes`).
- When a currency is added, renamed, or removed, rates synchronize automatically. If the upstream API can’t provide a rate, the change is rolled back and you’ll see a warning message.
- Exchange rates are available in the admin panel under `Currency Rates` (read-only summary of the data stored in the database). Base currency entries cannot be deleted.
