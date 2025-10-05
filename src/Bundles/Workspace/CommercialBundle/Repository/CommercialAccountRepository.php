<?php

namespace App\Bundles\Workspace\CommercialBundle\Repository;

use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommercialAccount>
 */
class CommercialAccountRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommercialAccount::class);
    }

    public function findByHandle(string $handle): ?CommercialAccount
    {
        return $this->createQueryBuilder('c')
            ->where('c.handle = :handle')
            ->setParameter('handle', $handle)
            ->getQuery()
            ->getOneOrNullResult();
    }
    
}