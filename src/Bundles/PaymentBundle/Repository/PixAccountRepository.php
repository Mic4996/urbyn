<?php

namespace App\Bundles\PaymentBundle\Repository;

use App\Bundles\PaymentBundle\Entity\PixAccount;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PixAccount>
 */
class PixAccountRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PixAccount::class);
    }
}