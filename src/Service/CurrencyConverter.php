<?php

namespace App\Service;

use App\Repository\CurrencyRateRepository;
use App\Repository\CurrencyRepository;
use RuntimeException;

final class CurrencyConverter
{
    public function __construct(
        private readonly CurrencyRateRepository $repository,
        private readonly CurrencyRepository $currencyRepository,
        private readonly string $baseCurrency,
    ) {
    }

    public function convert(float $amount, string $fromCurrency, string $toCurrency, int $scale = 2): float
    {
        $from = strtoupper($fromCurrency);
        $to   = strtoupper($toCurrency);

        $this->assertSupported($from);
        $this->assertSupported($to);

        if ($from === $to) {
            return round($amount, $scale);
        }

        $rates = $this->repository->getIndexedRates();
        $base = $this->getBaseCurrency();

        $fromRate = $this->resolveRate($rates, $from, $base);
        $toRate = $this->resolveRate($rates, $to, $base);

        $baseAmount = ($from === $base) ? $amount : $amount / $fromRate;

        $result = ($to === $base) ? $baseAmount : $baseAmount * $toRate;

        return round($result, $scale);
    }

    /**
     * @return string[]
     */
    public function getSupportedCurrencies(): array
    {
        $currencies = $this->currencyRepository->getAllCodes();
        $currencies[] = $this->getBaseCurrency();

        return array_values(array_unique(array_map(static fn (string $currency) => strtoupper($currency), $currencies)));
    }

    private function getBaseCurrency(): string
    {
        return strtoupper($this->baseCurrency);
    }

    /**
     * @param array<string,float> $rates
     */
    private function resolveRate(array $rates, string $currency, string $baseCurrency): float
    {
        if ($currency === $baseCurrency) {
            return 1.0;
        }

        if (!array_key_exists($currency, $rates)) {
            throw new RuntimeException(sprintf('Missing stored exchange rate for "%s".', $currency));
        }

        $rate = $rates[$currency];
        if (0.0 === $rate) {
            throw new RuntimeException(sprintf('Stored rate for "%s" is zero, cannot convert.', $currency));
        }

        return $rate;
    }

    private function assertSupported(string $currency): void
    {
        if (!in_array($currency, $this->getSupportedCurrencies(), true)) {
            throw new RuntimeException(sprintf('Currency "%s" is not supported.', $currency));
        }
    }
}
