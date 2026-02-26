<?php

namespace App\Bundles\PaymentBundle\Repository;

use App\Bundles\PaymentBundle\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function truncate(): void
    {
        $this->getEntityManager()
            ->getConnection()
            ->executeStatement('SET FOREIGN_KEY_CHECKS = 0; TRUNCATE TABLE ' . $this->getClassMetadata()->getTableName() . '; SET FOREIGN_KEY_CHECKS = 1;');
    }
}
