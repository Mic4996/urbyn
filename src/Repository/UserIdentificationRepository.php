<?php

namespace App\Repository;

use App\Entity\UserIdentification;
use App\Enum\UserIdentificationStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserIdentification>
 */
class UserIdentificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserIdentification::class);
    }

    public function countPendingVerifications(): int
    {
        return (int) $this->createQueryBuilder('ui')
            ->select('COUNT(ui.id)')
            ->where('ui.status = :status')
            ->setParameter('status', UserIdentificationStatus::PENDING->value)
            ->getQuery()
            ->getSingleScalarResult();
    }
}