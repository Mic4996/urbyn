<?php

namespace App\Bundles\PaymentBundle\Repository;

use App\Bundles\PaymentBundle\Entity\Entitlement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class EntitlementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Entitlement::class);
    }

    public function truncate(): void
    {
        $this->getEntityManager()
            ->getConnection()
            ->executeStatement('SET FOREIGN_KEY_CHECKS = 0; TRUNCATE TABLE ' . $this->getClassMetadata()->getTableName() . '; SET FOREIGN_KEY_CHECKS = 1;');
    }
}
