<?php

namespace App\Service;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use JsonException;
use RuntimeException;

final class FreeCurrencyApiClient
{
    private const LATEST_ENDPOINT = 'latest';

    public function __construct(
        private readonly ClientInterface $client,
        private readonly string $apiKey,
    ) {
    }

    /**
     * @param string[] $currencies
     * @return array<string,float>
     */
    public function fetchLatestRates(string $baseCurrency, array $currencies): array
    {
        $apiKey = trim($this->apiKey);
        if ('' === $apiKey) {
            throw new RuntimeException('FreeCurrencyAPI key is not configured.');
        }

        $query = [
            'apikey' => $apiKey,
            'base_currency' => strtoupper($baseCurrency),
        ];

        if ($currencies) {
            $query['currencies'] = implode(',', $this->normalizeCurrencies($currencies));
        }

        try {
            $response = $this->client->request('GET', self::LATEST_ENDPOINT, ['query' => $query]);
        } catch (GuzzleException $exception) {
            throw new RuntimeException('Failed to contact FreeCurrencyAPI.', 0, $exception);
        }

        if ($response->getStatusCode() >= 400) {
            throw new RuntimeException(sprintf('FreeCurrencyAPI responded with HTTP %d.', $response->getStatusCode()));
        }

        try {
            $payload = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Unable to decode FreeCurrencyAPI response.', 0, $exception);
        }

        if (!isset($payload['data']) || !is_array($payload['data'])) {
            throw new RuntimeException('Unexpected FreeCurrencyAPI payload: missing data section.');
        }

        $normalized = [];
        foreach ($payload['data'] as $currency => $value) {
            $currencyCode = strtoupper((string) $currency);
            if (!is_numeric($value)) {
                continue;
            }
            $normalized[$currencyCode] = (float) $value;
        }

        return $normalized;
    }

    /**
     * @param string[] $currencies
     * @return string[]
     */
    private function normalizeCurrencies(array $currencies): array
    {
        $normalized = array_map(static fn (string $code) => strtoupper($code), $currencies);

        return array_values(array_unique($normalized));
    }
}

