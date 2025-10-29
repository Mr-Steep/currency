<?php

namespace App\Repository;

use App\Entity\CurrencyRate;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CurrencyRate>
 */
class CurrencyRateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CurrencyRate::class);
    }

    public function findOneByCurrency(string $currency): ?CurrencyRate
    {
        return $this->findOneBy(['currency' => strtoupper($currency)]);
    }

    /**
     * @return array<string,float>
     */
    public function getIndexedRates(): array
    {
        $rates = [];
        foreach ($this->findAll() as $rateEntity) {
            $rates[$rateEntity->getCurrency()] = (float) $rateEntity->getRate();
        }

        return $rates;
    }

    public function getLatestFetchedAt(): ?DateTimeImmutable
    {
        /** @var CurrencyRate|null $rate */
        $rate = $this->createQueryBuilder('cr')
            ->orderBy('cr.fetchedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $rate?->getFetchedAt();
    }
}
