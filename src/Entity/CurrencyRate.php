<?php

namespace App\Entity;

use App\Repository\CurrencyRateRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CurrencyRateRepository::class)]
#[ORM\Table(name: 'currency_rates')]
#[ORM\UniqueConstraint(name: 'uniq_currency_rates_currency', fields: ['currency'])]
class CurrencyRate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 3)]
    private string $baseCurrency;

    #[ORM\Column(length: 3)]
    private string $currency;

    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 8)]
    private string $rate;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $fetchedAt;

    public function __construct(string $baseCurrency, string $currency, string $rate, DateTimeImmutable $fetchedAt)
    {
        $this->baseCurrency = strtoupper($baseCurrency);
        $this->currency = strtoupper($currency);
        $this->rate = $rate;
        $this->fetchedAt = $fetchedAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBaseCurrency(): string
    {
        return $this->baseCurrency;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getRate(): string
    {
        return $this->rate;
    }

    public function setRate(string $rate): void
    {
        $this->rate = $rate;
    }

    public function getFetchedAt(): DateTimeImmutable
    {
        return $this->fetchedAt;
    }

    public function setFetchedAt(DateTimeImmutable $fetchedAt): void
    {
        $this->fetchedAt = $fetchedAt;
    }
}

