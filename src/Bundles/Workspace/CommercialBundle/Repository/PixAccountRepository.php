<?php

namespace App\Bundles\Workspace\CommercialBundle\Repository;

use App\Bundles\Workspace\CommercialBundle\Entity\PixAccount;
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