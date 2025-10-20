<?php
// src/Repository/SlotRepository.php

namespace App\Repository;

use App\Entity\Slot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SlotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Slot::class);
    }

    /**
     * Блокировка слота для атомарных операций
     */
    public function lockSlot(int $slotId): void
    {
        $conn = $this->getEntityManager()->getConnection();
        $conn->executeStatement(
            'SELECT * FROM slots WHERE id = ? FOR UPDATE',
            [$slotId]
        );
    }
}
