<?php

namespace App\Service;

use App\Entity\CurrencyRate;
use App\Repository\CurrencyRateRepository;
use App\Repository\CurrencyRepository;
use DateInterval;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;

final class CurrencyRateSynchronizer
{
    private const DEFAULT_REFRESH_INTERVAL = 'P1D'; // 24 hours

    public function __construct(
        private readonly CurrencyRateRepository $repository,
        private readonly EntityManagerInterface $entityManager,
        private readonly FreeCurrencyApiClient $apiClient,
        private readonly CurrencyRepository $currencyRepository,
        private readonly string $baseCurrency,
    ) {
    }

    public function needsRefresh(): bool
    {
        $latest = $this->repository->getLatestFetchedAt();
        if (null === $latest) {
            return true;
        }

        $threshold = $latest->add(new DateInterval(self::DEFAULT_REFRESH_INTERVAL));

        return $threshold <= new DateTimeImmutable();
    }

    public function sync(): int
    {
        $currencies = $this->getEffectiveCurrencies();
        $baseCurrency = $this->getBaseCurrency();
        $currenciesWithoutBase = array_values(array_filter(
            $currencies,
            static fn (string $currency) => $currency !== $baseCurrency
        ));

        $rates = [];
        if ($currenciesWithoutBase) {
            $rates = $this->apiClient->fetchLatestRates($baseCurrency, $currenciesWithoutBase);
        }
        $rates[$baseCurrency] = 1.0;

        $now = new DateTimeImmutable();
        $existing = [];
        foreach ($this->repository->findAll() as $entity) {
            $existing[$entity->getCurrency()] = $entity;
        }

        $processed = 0;
        foreach ($currencies as $currency) {
            if (!array_key_exists($currency, $rates)) {
                throw new RuntimeException(sprintf('Missing exchange rate for currency "%s".', $currency));
            }

            $rateValue = $this->normalizeRateValue($rates[$currency]);

            if (isset($existing[$currency])) {
                $entity = $existing[$currency];
                $entity->setRate($rateValue);
                $entity->setFetchedAt($now);
            } else {
                $entity = new CurrencyRate($baseCurrency, $currency, $rateValue, $now);
                $this->entityManager->persist($entity);
            }

            ++$processed;
        }

        foreach ($existing as $currency => $entity) {
            if (!in_array($currency, $currencies, true)) {
                $this->entityManager->remove($entity);
            }
        }

        $this->entityManager->flush();

        return $processed;
    }

    /**
     * @return string[]
     */
    public function getSupportedCurrencies(): array
    {
        return $this->getEffectiveCurrencies();
    }

    public function getBaseCurrency(): string
    {
        return strtoupper($this->baseCurrency);
    }

    private function normalizeRateValue(float $value): string
    {
        return number_format($value, 8, '.', '');
    }

    /**
     * @return string[]
     */
    private function getEffectiveCurrencies(): array
    {
        $currencies = $this->currencyRepository->getAllCodes();
        $currencies[] = $this->getBaseCurrency();

        $currencies = array_values(array_unique(array_filter(
            array_map(static fn (string $currency) => strtoupper(trim($currency)), $currencies),
            static fn (string $currency) => '' !== $currency
        )));

        sort($currencies);

        return $currencies;
    }
}
