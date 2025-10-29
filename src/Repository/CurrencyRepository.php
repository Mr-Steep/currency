<?php

namespace App\Repository;

use App\Entity\Currency;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Currency>
 */
class CurrencyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Currency::class);
    }

    /**
     * @return string[]
     */
    public function getAllCodes(): array
    {
        $results = $this->createQueryBuilder('c')
            ->select('c.code AS code')
            ->orderBy('c.code', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_map(
            static fn (array $row): string => strtoupper($row['code']),
            $results
        );
    }
}
