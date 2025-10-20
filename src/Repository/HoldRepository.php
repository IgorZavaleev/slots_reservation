<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Hold;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class HoldRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Hold::class);
    }

    public function findOneWithLock(string $holdId): ?Hold
    {
        return $this->createQueryBuilder('h')
            ->where('h.id = :id')
            ->setParameter('id', $holdId)
            ->getQuery()
            ->setLockMode(\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult();
    }

    public function findOneByIdempotencyKey(string $idempotencyKey): ?Hold
    {
        return $this->createQueryBuilder('h')
            ->where('h.idempotencyKey = :key')
            ->setParameter('key', $idempotencyKey)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
