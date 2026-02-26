<?php

namespace App\Repository;

use App\Entity\Subscription;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Subscription::class);
    }

    public function truncate(): void
    {
        $this->getEntityManager()
            ->getConnection()
            ->executeStatement('SET FOREIGN_KEY_CHECKS = 0; TRUNCATE TABLE ' . $this->getClassMetadata()->getTableName() . '; SET FOREIGN_KEY_CHECKS = 1;');
    }
}
